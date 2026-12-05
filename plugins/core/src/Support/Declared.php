<?php

namespace Lasabro\Core\Support;

use Lasabro\Core\Database\Seeders\LanguageSeeder;
use Lasabro\Core\Models\Language;
use Lasabro\Core\Models\LookupType;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Models\Role;

/**
 * Writes the reference data plugins declare (resources/permissions.php, resources/lookups.php) and the menu rows and role grants
 * their seeders describe. Everything is idempotent. With $overwrite = false (plugin activation) only what is missing is created,
 * so labels an administrator edited are never reset; with $overwrite = true (a fresh `db:seed`) rows are brought back to their defaults.
 */
final class Declared
{
    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $items  [code, permission group, name]
     * @return array<int, string> the permission codes
     */
    public static function permissions(array $items, bool $overwrite = true): array
    {
        foreach ($items as [$code, $group, $name]) {
            $attributes = ['group_id' => Lookup::id('permission_group', $group), 'name' => $name];
            $overwrite ? Permission::updateOrCreate(['code' => $code], $attributes) : Permission::firstOrCreate(['code' => $code], $attributes);
        }

        return array_map(fn ($i) => $i[0], $items);
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: array}>  $items  [type code, type name, [[code, colour, icon, en, fr, rw, sw, sort?]]]
     * @return array<int, string> the lookup type codes
     */
    public static function lookups(array $items, bool $overwrite = true): array
    {
        if (! Language::query()->exists()) {
            (new LanguageSeeder)->run();   // labels need the languages; activating the core on an empty database must not fail
        }
        $langs = Language::pluck('id', 'code');
        foreach ($items as [$typeCode, $typeName, $rows]) {
            $type = $overwrite ? LookupType::updateOrCreate(['code' => $typeCode], ['name' => $typeName, 'is_system' => true])
                : LookupType::firstOrCreate(['code' => $typeCode], ['name' => $typeName, 'is_system' => true]);
            foreach ($rows as $i => $row) {
                [$code, $color, $icon, $en, $fr, $rw, $sw] = $row;
                $keys = ['lookup_type_id' => $type->id, 'organization_id' => null, 'code' => $code];
                $attributes = ['color' => $color, 'icon' => $icon, 'sort_order' => $row[7] ?? $i, 'is_system' => true, 'is_active' => true];
                $value = $overwrite ? LookupValue::updateOrCreate($keys, $attributes) : LookupValue::firstOrCreate($keys, $attributes);
                foreach (['en' => $en, 'fr' => $fr, 'rw' => $rw, 'sw' => $sw] as $lc => $label) {
                    $overwrite ? $value->translations()->updateOrCreate(['language_id' => $langs[$lc]], ['label' => $label])
                        : $value->translations()->firstOrCreate(['language_id' => $langs[$lc]], ['label' => $label]);
                }
            }
        }
        Lookup::flush();

        return array_map(fn ($i) => $i[0], $items);
    }

    /** @param array<int, array{0: string, 1: ?string, 2: string, 3: ?string, 4: ?string, 5: int}> $rows [code, parent code, icon, route, permission, order]; label key is "menu.<code>" */
    public static function menu(array $rows): void
    {
        $perm = fn (?string $c) => $c ? Permission::where('code', $c)->value('id') : null;
        foreach ($rows as [$code, $parent, $icon, $route, $p, $order]) {
            MenuItem::updateOrCreate(['code' => $code], [
                'parent_id' => $parent ? MenuItem::where('code', $parent)->value('id') : null, 'label_key' => "menu.$code", 'icon' => $icon,
                'route' => $route, 'permission_id' => $perm($p), 'sort_order' => $order, 'is_active' => true,
            ]);
        }
    }

    /** Adds permissions to the default roles of every organization; never removes one. @param array<string, array<int, string>> $grants role code => permission codes */
    public static function grant(array $grants): void
    {
        $ids = Permission::pluck('id', 'code');
        foreach (Organization::all() as $org) {
            foreach ($grants as $roleCode => $codes) {
                Role::withoutGlobalScopes()->where('organization_id', $org->id)->where('code', $roleCode)->first()
                    ?->permissions()->syncWithoutDetaching(collect($codes)->map(fn ($c) => $ids[$c])->all());
            }
        }
    }
}
