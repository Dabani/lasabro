<?php

namespace Lasabro\Core\Services\Navigation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lasabro\Core\Models\Language;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\MenuItemLabel;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Services\AuditLogger;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Support\Navigation\Limits;
use Lasabro\Core\Support\Navigation\NavigationError;

/** Groups and links an organization adds to its own navigation (R-39). */
class CustomItemService
{
    private const AUDITED = ['label', 'icon', 'route', 'external_url', 'parent_id', 'permission'];

    public function __construct(private OrganizationContext $ctx) {}

    private function org(): string
    {
        return $this->ctx->organizationId();
    }

    /** A custom item of this organization, or 404. Declared items and other organizations' items are not found. */
    public function find(string $id): MenuItem
    {
        return MenuItem::where('organization_id', $this->org())->where('is_custom', true)->findOrFail($id);
    }

    public function present(MenuItem $item): array
    {
        $kind = $item->external_url ? 'external' : ($item->route ? 'route' : 'group');
        $labels = MenuItemLabel::where('menu_item_id', $item->id)->join('languages', 'languages.id', '=', 'menu_item_labels.language_id')
            ->pluck('menu_item_labels.label', 'languages.code')->all();
        ksort($labels);

        return ['id' => $item->id, 'code' => $item->code, 'kind' => $kind, 'label' => $item->label, 'labels' => $labels ?: null, 'icon' => $item->icon,
            'route' => $item->route, 'external_url' => $item->external_url, 'open_in_new_tab' => (bool) $item->open_in_new_tab,
            'permission_code' => $item->permission?->code, 'parent_id' => $item->parent_id, 'sort_order' => (int) $item->sort_order];
    }

    public function create(array $data): MenuItem
    {
        $item = DB::transaction(function () use ($data) {
            if (MenuItem::where('organization_id', $this->org())->where('is_custom', true)->count() >= Limits::MAX_CUSTOM_ITEMS_PER_ORG) {
                NavigationError::fail(422, 'custom_limit');
            }
            $kind = $data['kind'];
            $code = 'custom.'.strtolower((string) Str::ulid());
            $parentId = $data['parent_id'] ?? null;
            $this->assertPlacement($parentId, null, $kind === 'group');
            $permissionId = $this->permissionId($data['permission_code'] ?? null);

            $item = MenuItem::create([
                'organization_id' => $this->org(), 'code' => $code, 'label_key' => "menu.{$code}", 'label' => trim($data['label']),
                'icon' => $data['icon'], 'route' => $kind === 'route' ? $data['route'] : null,
                'external_url' => $kind === 'external' ? $data['external_url'] : null, 'open_in_new_tab' => $kind === 'external',
                'permission_id' => $permissionId, 'parent_id' => $parentId, 'sort_order' => $data['sort_order'] ?? 100,
                'plugin_id' => null, 'is_custom' => true, 'is_active' => true, 'created_by' => $this->ctx->userId(),
            ]);
            $this->replaceLabels($item, $data['labels'] ?? []);
            AuditLogger::log('navigation_item.created', $item, [], $this->audited($item));

            return $item;
        });
        NavigationCache::bumpOrganization($this->org());

        return $item;
    }

    public function update(string $id, array $data): MenuItem
    {
        $item = DB::transaction(function () use ($id, $data) {
            $item = MenuItem::where('organization_id', $this->org())->where('is_custom', true)->lockForUpdate()->findOrFail($id);
            $old = $this->audited($item);
            $kind = $item->external_url ? 'external' : ($item->route ? 'route' : 'group');

            if (array_key_exists('parent_id', $data) && $data['parent_id'] !== $item->parent_id) {
                $this->assertPlacement($data['parent_id'], $item, $kind === 'group');
            }
            $changes = [];
            foreach (['icon', 'sort_order', 'parent_id'] as $field) {
                if (array_key_exists($field, $data)) {
                    $changes[$field] = $data[$field];
                }
            }
            if (array_key_exists('label', $data)) {
                $changes['label'] = trim($data['label']);
            }
            if ($kind === 'route' && array_key_exists('route', $data)) {
                $changes['route'] = $data['route'];
            }
            if ($kind === 'external' && array_key_exists('external_url', $data)) {
                $changes['external_url'] = $data['external_url'];
            }
            if (array_key_exists('permission_code', $data)) {
                $changes['permission_id'] = $this->permissionId($data['permission_code']);
            }
            $item->fill($changes)->save();
            if (array_key_exists('labels', $data)) {
                $this->replaceLabels($item, $data['labels'] ?? []);
            }
            AuditLogger::log('navigation_item.updated', $item, $old, $this->audited($item->refresh()));

            return $item;
        });
        NavigationCache::bumpOrganization($this->org());

        return $item;
    }

    public function delete(string $id): void
    {
        DB::transaction(function () use ($id) {
            $item = MenuItem::where('organization_id', $this->org())->where('is_custom', true)->lockForUpdate()->findOrFail($id);
            if (MenuItem::where('parent_id', $item->id)->exists()) {
                NavigationError::fail(409, 'item_has_children');
            }
            $old = $this->audited($item);
            $item->delete();   // overrides, favorites, recents and labels cascade
            AuditLogger::log('navigation_item.deleted', $item, $old, []);
        });
        NavigationCache::bumpOrganization($this->org());
    }

    private function permissionId(?string $code): ?string
    {
        if ($code === null) {
            return null;
        }

        return Permission::where('code', $code)->value('id') ?? NavigationError::invalid('permission_code', 'unknown_permission');
    }

    private function replaceLabels(MenuItem $item, array $labels): void
    {
        MenuItemLabel::where('menu_item_id', $item->id)->delete();
        if ($labels === []) {
            return;
        }
        $languages = Language::pluck('id', 'code');
        foreach ($labels as $code => $text) {
            if (! isset($languages[$code])) {
                NavigationError::invalid("labels.{$code}", 'unknown_language');
            }
            MenuItemLabel::create(['menu_item_id' => $item->id, 'language_id' => $languages[$code], 'label' => trim($text)]);
        }
    }

    /**
     * Where an item may go: under a group of the catalog, within three levels, never inside its own subtree.
     * A group needs room for at least one link below it, so it may sit on level 1 or 2 only.
     */
    private function assertPlacement(?string $parentId, ?MenuItem $moving, bool $isGroup): void
    {
        $rows = MenuItem::where('is_active', true)->where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->org()))
            ->get(['id', 'parent_id', 'route', 'external_url'])->keyBy('id');

        $depth = 0;
        if ($parentId !== null) {
            $parent = $rows[$parentId] ?? null;
            if ($parent === null) {
                NavigationError::invalid('parent_id', 'unknown_item');
            }
            if ($parent->route !== null || $parent->external_url !== null) {
                NavigationError::invalid('parent_id', 'not_a_group', 'invalid_structure');
            }
            for ($node = $parent, $seen = []; $node !== null; $node = $rows[$node->parent_id] ?? null) {
                if (isset($seen[$node->id]) || $node->id === $moving?->id) {
                    NavigationError::invalid('parent_id', 'move_invalid', 'invalid_structure');
                }
                $seen[$node->id] = true;
                $depth++;
            }
        }

        $below = $moving === null ? 0 : $this->height($rows, $moving->id);
        $level = $depth + 1;
        if ($level + $below > Limits::MAX_DEPTH || ($isGroup && $level >= Limits::MAX_DEPTH)) {
            NavigationError::invalid('parent_id', 'move_invalid', 'invalid_structure');
        }
    }

    /** Levels below an item. */
    private function height($rows, string $id): int
    {
        $max = 0;
        foreach ($rows->where('parent_id', $id) as $child) {
            $max = max($max, 1 + $this->height($rows, $child->id));
        }

        return $max;
    }

    private function audited(MenuItem $i): array
    {
        return ['label' => $i->label, 'icon' => $i->icon, 'route' => $i->route, 'external_url' => $i->external_url,
            'parent_id' => $i->parent_id, 'permission' => $i->permission_id ? Permission::whereKey($i->permission_id)->value('code') : null];
    }
}
