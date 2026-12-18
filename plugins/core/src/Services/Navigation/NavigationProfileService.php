<?php

namespace Lasabro\Core\Services\Navigation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lasabro\Core\Models\Language;
use Lasabro\Core\Models\NavigationProfile;
use Lasabro\Core\Models\NavigationProfileItem;
use Lasabro\Core\Models\NavigationProfileItemLabel;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Models\Setting;
use Lasabro\Core\Services\AuditLogger;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Services\SettingsService;
use Lasabro\Core\Support\Navigation\Limits;
use Lasabro\Core\Support\Navigation\NavigationError;

/** Everything an administrator can do to navigation profiles. Each write is one transaction with its audit record. */
class NavigationProfileService
{
    /** Fields an entry of the bulk save may carry (R-36). */
    private const ENTRY_FIELDS = ['item_id', 'hidden', 'parent_id', 'sort_order', 'icon', 'labels'];

    public function __construct(private OrganizationContext $ctx, private NavigationResolver $resolver) {}

    private function org(): string
    {
        return $this->ctx->organizationId();
    }

    /** @return array<string, mixed> */
    public function present(NavigationProfile $p): array
    {
        return ['id' => $p->id, 'code' => $p->code, 'name' => $p->name, 'description' => $p->description,
            'base_profile_id' => $p->base_profile_id, 'version' => (int) $p->version];
    }

    /** A profile of this organization, or 404. */
    public function find(string $id): NavigationProfile
    {
        return NavigationProfile::where('organization_id', $this->org())->findOrFail($id);
    }

    public function list(): array
    {
        $default = $this->defaultId();
        $roles = DB::table('navigation_profile_roles')->where('organization_id', $this->org())->get(['profile_id', 'role_id'])->groupBy('profile_id');
        $counts = DB::table('navigation_profile_items')->join('navigation_profiles as p', 'p.id', '=', 'profile_id')
            ->where('p.organization_id', $this->org())->selectRaw('profile_id, count(*) as n')->groupBy('profile_id')->pluck('n', 'profile_id');

        return NavigationProfile::where('organization_id', $this->org())->orderBy('name')->orderBy('code')->get()
            ->map(fn (NavigationProfile $p) => $this->present($p) + [
                'is_default' => $p->id === $default,
                'role_ids' => ($roles[$p->id] ?? collect())->pluck('role_id')->values()->all(),
                'override_count' => (int) ($counts[$p->id] ?? 0),
            ])->all();
    }

    private function defaultId(): ?string
    {
        $value = Setting::withoutGlobalScopes()->where('organization_id', $this->org())->where('key', NavigationProfileSelector::DEFAULT_SETTING)->value('value_text');

        return $value ?: null;
    }

    // ------------------------------------------------------------------ R-32 .. R-34

    public function create(array $data): NavigationProfile
    {
        $profile = DB::transaction(function () use ($data) {
            if (NavigationProfile::where('organization_id', $this->org())->count() >= Limits::MAX_PROFILES_PER_ORG) {
                NavigationError::fail(422, 'profile_limit');
            }
            if (($data['base_profile_id'] ?? null) !== null) {
                $this->assertUsableBase($data['base_profile_id'], null);
            }
            $source = null;
            if (($data['copy_from'] ?? null) !== null && $data['copy_from'] !== 'system') {
                $source = NavigationProfile::where('organization_id', $this->org())->find($data['copy_from'])
                    ?? NavigationError::invalid('copy_from', 'unknown_profile');
            }

            $profile = NavigationProfile::create([
                'organization_id' => $this->org(), 'code' => $this->uniqueCode($data['name']), 'name' => trim($data['name']),
                'description' => $data['description'] ?? null, 'base_profile_id' => $data['base_profile_id'] ?? null,
                'version' => 1, 'created_by' => $this->ctx->userId(),
            ]);
            if ($source !== null) {
                $this->copyOverrides($source, $profile);
            }
            AuditLogger::log('navigation_profile.created', $profile, [], ['name' => $profile->name, 'code' => $profile->code, 'base_profile_id' => $profile->base_profile_id]);

            return $profile;
        });
        NavigationCache::bumpOrganization($this->org());

        return $profile;
    }

    public function update(string $id, array $data): NavigationProfile
    {
        $profile = DB::transaction(function () use ($id, $data) {
            $profile = NavigationProfile::where('organization_id', $this->org())->lockForUpdate()->findOrFail($id);
            $this->assertVersion($profile, (int) $data['version']);

            if (array_key_exists('base_profile_id', $data) && $data['base_profile_id'] !== null && $data['base_profile_id'] !== $profile->base_profile_id) {
                $this->assertUsableBase($data['base_profile_id'], $profile);
            }
            $changes = [];
            foreach (['name', 'description', 'base_profile_id'] as $field) {
                if (array_key_exists($field, $data)) {
                    $changes[$field] = $field === 'name' ? trim($data[$field]) : $data[$field];
                }
            }
            $old = $profile->only(['name', 'description', 'base_profile_id']);
            $profile->fill($changes);
            $profile->version = (int) $profile->version + 1;
            $profile->save();
            AuditLogger::log('navigation_profile.updated', $profile, $old, $profile->only(['name', 'description', 'base_profile_id']));

            return $profile;
        });
        NavigationCache::bumpOrganization($this->org());

        return $profile;
    }

    public function delete(string $id): void
    {
        DB::transaction(function () use ($id) {
            $profile = NavigationProfile::where('organization_id', $this->org())->lockForUpdate()->findOrFail($id);
            $isBase = NavigationProfile::where('organization_id', $this->org())->where('base_profile_id', $profile->id)->exists();
            if ($isBase || $this->defaultId() === $profile->id) {
                NavigationError::fail(409, 'profile_in_use');
            }
            $profile->delete();   // overrides, labels and role assignments cascade
            AuditLogger::log('navigation_profile.deleted', $profile, ['name' => $profile->name, 'code' => $profile->code], []);
        });
        NavigationCache::bumpOrganization($this->org());
    }

    /** A base is a profile of this organization that has no base itself, and is not the profile being changed. */
    private function assertUsableBase(string $baseId, ?NavigationProfile $for): void
    {
        $base = NavigationProfile::where('organization_id', $this->org())->find($baseId);
        if ($base === null || $base->base_profile_id !== null || $base->id === $for?->id) {
            NavigationError::invalid('base_profile_id', 'invalid_base', 'invalid_base');
        }
        if ($for !== null && NavigationProfile::where('organization_id', $this->org())->where('base_profile_id', $for->id)->exists()) {
            NavigationError::invalid('base_profile_id', 'invalid_base', 'invalid_base');
        }
    }

    private function assertVersion(NavigationProfile $profile, int $sent): void
    {
        if ((int) $profile->version !== $sent) {
            NavigationError::fail(409, 'version_conflict', null, [], ['current_version' => (int) $profile->version]);
        }
    }

    private function uniqueCode(string $name): string
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(Str::ascii($name))), '_');
        $base = substr($slug === '' ? 'profile' : $slug, 0, Limits::PROFILE_CODE_MAX);
        $taken = NavigationProfile::where('organization_id', $this->org())->pluck('code')->flip();
        for ($n = 1, $code = $base; isset($taken[$code]); $n++) {
            $suffix = '_'.($n + 1);
            $code = substr($base, 0, Limits::PROFILE_CODE_MAX - strlen($suffix)).$suffix;
        }

        return $code;
    }

    private function copyOverrides(NavigationProfile $from, NavigationProfile $to): void
    {
        foreach (NavigationProfileItem::where('profile_id', $from->id)->with('labels')->get() as $row) {
            $copy = NavigationProfileItem::create(['profile_id' => $to->id] + $row->only(['menu_item_id', 'is_hidden', 'reparent', 'parent_menu_item_id', 'sort_order', 'icon']));
            foreach ($row->labels as $label) {
                NavigationProfileItemLabel::create(['profile_item_id' => $copy->id, 'language_id' => $label->language_id, 'label' => $label->label]);
            }
        }
    }

    // ------------------------------------------------------------------ R-35

    /** @return array{profile: array, items: list<array>} */
    public function tree(string $id): array
    {
        $isSystem = $id === 'system';
        $profile = $isSystem ? null : $this->find($id);
        $effective = $this->resolver->effectiveItems($this->org(), $profile?->id);
        $below = $isSystem ? $effective : $this->resolver->effectiveItems($this->org(), $profile->base_profile_id);

        $own = [];
        if ($profile !== null) {
            foreach (NavigationProfileItem::where('profile_id', $profile->id)->withCount('labels')->get() as $row) {
                $own[$row->menu_item_id] = $row;
            }
        }

        $children = [];
        foreach ($effective as $item) {
            $children[$item['parent'] ?? ''][] = $item;
        }
        foreach ($children as &$siblings) {
            usort($siblings, fn (array $a, array $b) => [$a['sort'], $a['created_at'], $a['id']] <=> [$b['sort'], $b['created_at'], $b['id']]);
        }
        unset($siblings);

        $node = function (array $i, int $depth) use (&$node, $children, $below, $own): array {
            $kids = $depth < Limits::MAX_DEPTH ? array_map(fn (array $c) => $node($c, $depth + 1), $children[$i['id']] ?? []) : [];
            $under = $below[$i['id']];
            $row = $own[$i['id']] ?? null;
            $labels = $i['labels'];
            ksort($labels);
            $hidden = (bool) ($i['hidden'] ?? false);
            $inheritedHidden = (bool) ($under['hidden'] ?? false);

            return [
                'id' => $i['id'], 'code' => $i['code'], 'label_key' => $i['label_key'], 'label' => $i['label'], 'labels' => $labels ?: null,
                'icon' => $i['icon'], 'route' => $i['route'], 'external_url' => $i['external_url'], 'open_in_new_tab' => $i['open_in_new_tab'],
                'description_key' => $i['description_key'], 'is_custom' => $i['is_custom'], 'children' => $kids,
                'plugin_id' => $i['plugin_id'], 'permission' => $i['permission'], 'hidden' => $hidden,
                'empty' => $i['route'] === null && $i['external_url'] === null && $kids === [],
                'inherited' => ['parent_id' => $under['parent'], 'sort_order' => $under['sort'], 'icon' => $under['icon'], 'hidden' => $inheritedHidden],
                'overridden' => [
                    'hidden' => $row !== null && (bool) $row->is_hidden !== $inheritedHidden, 'parent' => $row !== null && (bool) $row->reparent,
                    'sort' => $row?->sort_order !== null, 'icon' => $row?->icon !== null, 'labels' => ($row?->labels_count ?? 0) > 0,
                ],
            ];
        };

        return [
            'profile' => $profile ? $this->present($profile) : ['id' => 'system', 'code' => 'system', 'name' => null, 'description' => null, 'base_profile_id' => null, 'version' => 0],
            'items' => array_map(fn (array $i) => $node($i, 1), $children[''] ?? []),
        ];
    }

    // ------------------------------------------------------------------ R-36

    /** @return int the new version */
    public function saveItems(string $id, int $version, array $entries): int
    {
        if ($id === 'system') {
            NavigationError::fail(422, 'system_readonly');
        }
        $profile = $this->find($id);
        $catalog = $this->resolver->effectiveItems($this->org(), null);
        $languages = Language::pluck('id', 'code');

        $seen = [];
        foreach ($entries as $i => $entry) {
            foreach (array_diff(array_keys($entry), self::ENTRY_FIELDS) as $extra) {
                NavigationError::invalid("items.{$i}.{$extra}", 'field_not_accepted');
            }
            if (! isset($catalog[$entry['item_id']])) {
                NavigationError::invalid("items.{$i}.item_id", 'unknown_item');
            }
            if (isset($seen[$entry['item_id']])) {
                NavigationError::invalid("items.{$i}.item_id", 'duplicate');
            }
            $seen[$entry['item_id']] = true;
            if (($entry['parent_id'] ?? null) !== null && ! isset($catalog[$entry['parent_id']])) {
                NavigationError::invalid("items.{$i}.parent_id", 'unknown_item');
            }
            foreach (array_keys($entry['labels'] ?? []) as $language) {
                if (! isset($languages[$language])) {
                    NavigationError::invalid("items.{$i}.labels.{$language}", 'unknown_language');
                }
            }
        }

        $new = DB::transaction(function () use ($profile, $version, $entries, $languages) {
            $locked = NavigationProfile::where('organization_id', $this->org())->lockForUpdate()->findOrFail($profile->id);
            $this->assertVersion($locked, $version);

            // What each item would be without this profile: only a difference is worth a row.
            $inherited = $this->resolver->effectiveItems($this->org(), $locked->base_profile_id);
            $kept = [];
            foreach ($entries as $i => $entry) {
                $entry['labels'] = array_map('trim', $entry['labels'] ?? []);
                $entry['hidden'] = (bool) ($entry['hidden'] ?? false);
                if (! $this->isNoOp($entry, $inherited[$entry['item_id']])) {
                    $kept[$i] = $entry;
                }
            }

            NavigationProfileItem::where('profile_id', $locked->id)->delete();   // labels cascade
            foreach ($kept as $entry) {
                $row = NavigationProfileItem::create([
                    'profile_id' => $locked->id, 'menu_item_id' => $entry['item_id'], 'is_hidden' => $entry['hidden'],
                    'reparent' => array_key_exists('parent_id', $entry), 'parent_menu_item_id' => $entry['parent_id'] ?? null,
                    'sort_order' => $entry['sort_order'] ?? null, 'icon' => $entry['icon'] ?? null,
                ]);
                foreach ($entry['labels'] as $code => $text) {
                    NavigationProfileItemLabel::create(['profile_item_id' => $row->id, 'language_id' => $languages[$code], 'label' => $text]);
                }
            }

            // Structure is judged on the tree these rows produce, so a cycle made by two entries together is found.
            $effective = $this->resolver->effectiveItems($this->org(), $locked->id, false);
            $moved = array_values(array_map(fn (array $e) => $e['item_id'], array_filter($kept, fn (array $e) => array_key_exists('parent_id', $e))));
            $index = array_flip(array_map(fn (array $e) => $e['item_id'], $entries));
            foreach ($this->resolver->unsafeMoves($effective, $moved) as $itemId) {
                NavigationError::invalid("items.{$index[$itemId]}.parent_id", 'move_invalid', 'invalid_structure');
            }

            $next = (int) $locked->version + 1;
            $locked->forceFill(['version' => $next])->save();
            AuditLogger::log('navigation_item.overrides_saved', $locked, ['version' => $version], [
                'version' => $next,
                'hidden' => count(array_filter($kept, fn ($e) => $e['hidden'])),
                'moved' => count(array_filter($kept, fn ($e) => array_key_exists('parent_id', $e))),
                'reordered' => count(array_filter($kept, fn ($e) => isset($e['sort_order']))),
                'renamed' => count(array_filter($kept, fn ($e) => $e['labels'] !== [])),
                'reiconed' => count(array_filter($kept, fn ($e) => isset($e['icon']))),
            ]);

            return $next;
        });
        NavigationCache::bumpOrganization($this->org());

        return $new;
    }

    private function isNoOp(array $entry, array $inherited): bool
    {
        if ($entry['hidden'] !== (bool) ($inherited['hidden'] ?? false)) {
            return false;
        }
        if (array_key_exists('parent_id', $entry) && $entry['parent_id'] !== $inherited['parent']) {
            return false;
        }
        if (isset($entry['sort_order']) && $entry['sort_order'] !== $inherited['sort']) {
            return false;
        }
        if (isset($entry['icon']) && $entry['icon'] !== $inherited['icon']) {
            return false;
        }
        foreach ($entry['labels'] as $code => $text) {
            if (($inherited['labels'][$code] ?? null) !== $text) {
                return false;
            }
        }

        return true;
    }

    // ------------------------------------------------------------------ R-37, R-38

    /** @return list<string> */
    public function assignRoles(string $id, array $roleIds): array
    {
        $profile = $this->find($id);
        $roles = Role::whereIn('id', $roleIds)->get()->keyBy('id');
        foreach ($roleIds as $i => $roleId) {
            if (! isset($roles[$roleId])) {
                NavigationError::invalid("role_ids.{$i}", 'unknown_role');
            }
        }

        DB::transaction(function () use ($profile, $roleIds, $roles) {
            $table = DB::table('navigation_profile_roles');
            $before = Role::whereIn('id', (clone $table)->where('profile_id', $profile->id)->pluck('role_id'))->pluck('code')->sort()->implode(',');
            (clone $table)->where('profile_id', $profile->id)->whereNotIn('role_id', $roleIds)->delete();
            $now = now();
            foreach ($roleIds as $roleId) {   // a role that had another profile is moved: its one row is rewritten
                (clone $table)->updateOrInsert(['role_id' => $roleId], ['profile_id' => $profile->id, 'organization_id' => $this->org(), 'created_at' => $now, 'updated_at' => $now]);
            }
            AuditLogger::log('navigation_profile.roles_assigned', $profile, ['roles' => $before], ['roles' => $roles->pluck('code')->sort()->implode(',')]);
        });
        NavigationCache::bumpOrganization($this->org());

        return array_values($roleIds);
    }

    public function setDefault(?string $profileId): void
    {
        $profile = $profileId === null ? null : (NavigationProfile::where('organization_id', $this->org())->find($profileId) ?? NavigationError::invalid('profile_id', 'unknown_profile'));
        DB::transaction(function () use ($profile) {
            $old = $this->defaultId();
            SettingsService::set($this->org(), NavigationProfileSelector::DEFAULT_SETTING, $profile?->id ?? '');
            AuditLogger::log('navigation_profile.set_default', $profile, ['default_profile_id' => $old], ['default_profile_id' => $profile?->id]);
        });
        NavigationCache::bumpOrganization($this->org());
    }

    // ------------------------------------------------------------------ R-40

    /** The saved profile as a person holding exactly this role would see it. The previewer's own permissions play no part. */
    public function preview(string $id, string $roleId): array
    {
        $profile = $id === 'system' ? null : $this->find($id);
        $role = Role::with('permissions')->find($roleId) ?? NavigationError::invalid('role_id', 'unknown_role');

        return $this->resolver->resolve($this->org(), $profile?->id, $role->permissions->pluck('code')->all());
    }
}
