<?php

namespace Lasabro\PluginManager\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Models\Language;
use Lasabro\Core\Models\LookupType;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Support\Lookup;

/**
 * Permissions, permission group and menu entry of the Plugin Manager. Idempotent. Only the administrator role is granted the permissions:
 * switching plugins on and off, or installing packages, changes the whole installation. rw / sw labels need native review.
 */
class PluginManagerSeeder extends Seeder
{
    private const PERMS = [
        'plugins.view' => 'See the installed plugins, their dependencies and history',
        'plugins.manage' => 'Install, activate, deactivate and uninstall plugins',
        'plugins.install' => 'Add and remove plugin packages with composer and npm, and run the package audit',
    ];

    public function run(): void
    {
        $this->lookups();
        foreach (self::PERMS as $code => $name) {
            Permission::updateOrCreate(['code' => $code], ['group_id' => Lookup::id('permission_group', 'plugins'), 'name' => $name]);
        }
        $this->menu();
        $ids = Permission::pluck('id', 'code');
        foreach (Organization::all() as $org) {
            Role::withoutGlobalScopes()->where('organization_id', $org->id)->where('code', 'admin')->first()
                ?->permissions()->syncWithoutDetaching(collect(array_keys(self::PERMS))->map(fn ($c) => $ids[$c])->all());
        }
    }

    private function menu(): void
    {
        $parent = MenuItem::where('code', 'admin.system')->value('id') ?? MenuItem::where('code', 'admin')->value('id');
        MenuItem::updateOrCreate(['code' => 'admin.plugins'], [
            'parent_id' => $parent, 'label_key' => 'menu.admin.plugins', 'icon' => 'IconPuzzle', 'route' => '/admin/plugins',
            'permission_id' => Permission::where('code', 'plugins.view')->value('id'), 'sort_order' => 90, 'is_active' => true,
        ]);
    }

    private function lookups(): void
    {
        $langs = Language::pluck('id', 'code');
        $type = LookupType::where('code', 'permission_group')->first() ?? LookupType::create(['code' => 'permission_group', 'name' => 'Permission group', 'is_system' => true]);
        $start = (int) (LookupValue::where('lookup_type_id', $type->id)->max('sort_order') ?? -1);
        $v = LookupValue::firstOrNew(['lookup_type_id' => $type->id, 'organization_id' => null, 'code' => 'plugins']);
        if (! $v->exists) {
            $v->sort_order = $start + 1;
        }
        $v->fill(['color' => 'grape', 'icon' => null, 'is_system' => true, 'is_active' => true])->save();
        foreach (['en' => 'Plugins', 'fr' => 'Extensions', 'rw' => 'Ibyongerwaho', 'sw' => 'Programu-jalizi'] as $lc => $label) {
            $v->translations()->updateOrCreate(['language_id' => $langs[$lc]], ['label' => $label]);
        }
    }
}
