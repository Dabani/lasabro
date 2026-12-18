<?php

namespace Lasabro\Core\Support\Lasabro;

use Illuminate\Support\Facades\DB;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Services\Navigation\NavigationCache;
use Lasabro\Framework\Contracts\DeclarationHandler;
use Lasabro\Framework\Plugin\Manifest;
use Lasabro\Framework\Plugin\PluginException;

/** Declaration type `navigation`: resources/navigation.php holds the menu items a plugin owns, which are written here. */
final class NavigationDeclarationHandler implements DeclarationHandler
{
    public function type(): string
    {
        return 'navigation';
    }

    public function sync(Manifest $plugin, array $items): array
    {
        $codes = DB::transaction(function () use ($plugin, $items) {
            DeclarationShape::navigation($plugin->id, $items);
            $ordered = $this->parentsFirst($items);

            $owned = MenuItem::whereIn('code', array_column($ordered, 0))->get()->keyBy('code');
            foreach ($owned as $code => $row) {
                $owner = $row->is_custom ? 'a custom item' : $row->plugin_id;
                if ($owner !== null && $owner !== $plugin->id) {
                    throw new PluginException("{$plugin->id}: menu code {$code} belongs to {$owner}");
                }
            }

            $permissions = Permission::pluck('id', 'code');
            foreach ($ordered as $item) {
                [$code, $parent, $icon, $route, $permission, $sort] = $item;
                // A row without an owner was written by a seeder: it is taken over here.
                MenuItem::updateOrCreate(['code' => $code], [
                    'organization_id' => null, 'plugin_id' => $plugin->id, 'is_custom' => false, 'label_key' => "menu.{$code}",
                    'label' => null, 'parent_id' => $parent === null ? null : MenuItem::where('code', $parent)->value('id'),
                    'icon' => $icon, 'route' => $route, 'external_url' => null,
                    'permission_id' => $permission === null ? null : $permissions[$permission],
                    'sort_order' => $sort, 'description_key' => $item[6] ?? null, 'is_active' => true,
                ]);
            }

            return array_column($ordered, 0);
        });
        NavigationCache::bumpGlobal();

        return $codes;
    }

    public function setActive(Manifest $plugin, bool $active, array $codes): void
    {
        MenuItem::where('plugin_id', $plugin->id)->whereIn('code', $codes)->update(['is_active' => $active]);
        NavigationCache::bumpGlobal();
    }

    /** Deletes the plugin's rows. Anything else placed under them moves to module level first, so it is not deleted too. */
    public function remove(Manifest $plugin, array $codes): void
    {
        DB::transaction(function () use ($plugin, $codes) {
            $ids = MenuItem::where('plugin_id', $plugin->id)->whereIn('code', $codes)->pluck('id');
            MenuItem::whereIn('parent_id', $ids)->whereNotIn('id', $ids)->update(['parent_id' => null]);
            MenuItem::whereIn('id', $ids)->delete();
        });
        NavigationCache::bumpGlobal();
    }

    /** @return list<array> ordered by depth within the file, then by code */
    private function parentsFirst(array $items): array
    {
        $byCode = array_column($items, null, 0);
        $depth = function (array $item) use (&$depth, $byCode): int {
            return isset($byCode[$item[1] ?? '']) ? 1 + $depth($byCode[$item[1]]) : 0;
        };
        usort($items, fn (array $a, array $b) => [$depth($a), $a[0]] <=> [$depth($b), $b[0]]);

        return $items;
    }
}
