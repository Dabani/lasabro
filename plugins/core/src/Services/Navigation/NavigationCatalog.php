<?php

namespace Lasabro\Core\Services\Navigation;

use Illuminate\Support\Facades\DB;
use Lasabro\Core\Models\MenuItem;

/** Loads the active menu items an organization can see, with permission codes and custom labels. No logic. */
class NavigationCatalog
{
    /** @return array<string, array<string, mixed>> keyed by item id */
    public function items(string $organizationId): array
    {
        $rows = MenuItem::query()->leftJoin('permissions', 'permissions.id', '=', 'menu_items.permission_id')
            ->where('menu_items.is_active', true)
            ->where(fn ($q) => $q->whereNull('menu_items.organization_id')->orWhere('menu_items.organization_id', $organizationId))
            ->get(['menu_items.*', 'permissions.code as permission_code']);

        $custom = $rows->where('is_custom', true)->pluck('id')->all();
        $labels = [];
        if ($custom !== []) {
            foreach (DB::table('menu_item_labels')->join('languages', 'languages.id', '=', 'menu_item_labels.language_id')
                ->whereIn('menu_item_id', $custom)->get(['menu_item_id', 'languages.code', 'label']) as $l) {
                $labels[$l->menu_item_id][$l->code] = $l->label;
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $out[$r->id] = [
                'id' => $r->id, 'plugin_id' => $r->plugin_id, 'code' => $r->code, 'label_key' => $r->label_key,
                'label' => $r->is_custom ? $r->label : null, 'labels' => $labels[$r->id] ?? [],
                'icon' => $r->icon, 'route' => $r->route ?: null, 'external_url' => $r->external_url ?: null,
                'open_in_new_tab' => (bool) $r->open_in_new_tab, 'description_key' => $r->description_key,
                'is_custom' => (bool) $r->is_custom, 'permission' => $r->permission_code, 'parent' => $r->parent_id,
                'sort' => (int) $r->sort_order, 'created_at' => (string) $r->created_at,
            ];
        }

        return $out;
    }
}
