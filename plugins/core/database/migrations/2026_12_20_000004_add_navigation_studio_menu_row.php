<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\Permission;

/**
 * Lasabro.Core: puts Navigation Studio into the Administration menu of installations that already have one (the same row
 * MenuAndWidgetSeeder gives a fresh installation). Guarded three ways: there is an `admin.system` section to put it under,
 * the row is not there yet, and the permission it needs exists (a row without a permission would be shown to everyone).
 */
return new class extends Migration
{
    private const CODE = 'admin.navigation';

    public function up(): void
    {
        if (! Schema::hasTable('menu_items') || ! Schema::hasTable('permissions')) {
            return;
        }
        $parent = MenuItem::where('code', 'admin.system')->value('id');
        if ($parent === null || MenuItem::where('code', self::CODE)->exists()) {
            return;
        }
        $permission = Permission::where('code', 'navigation.view')->value('id');
        if ($permission === null) {
            return;
        }

        MenuItem::create([
            'code' => self::CODE, 'parent_id' => $parent, 'label_key' => 'menu.admin.navigation', 'icon' => 'IconLayoutSidebar',
            'route' => '/admin/navigation', 'permission_id' => $permission, 'sort_order' => 8, 'is_active' => true,
        ]);
    }

    /** Removes only the row this migration may have added, never a custom item that happens to share the code. */
    public function down(): void
    {
        if (Schema::hasTable('menu_items')) {
            MenuItem::where('code', self::CODE)->where('is_custom', false)->delete();
        }
    }
};
