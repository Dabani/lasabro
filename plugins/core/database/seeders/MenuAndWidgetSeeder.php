<?php

namespace Lasabro\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Models\DashboardWidget;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Support\Lookup;

/** The dashboard widgets of the core. Its menu rows are declared in resources/navigation.php (the class name is kept so existing seeder lists keep working). */
class MenuAndWidgetSeeder extends Seeder
{
    public function run(): void
    {
        $perm = fn (?string $c) => $c ? Permission::where('code', $c)->value('id') : null;

        // [code, type, permission, width, icon, colour]  name_key = "widget.<code>"
        foreach ([
            ['welcome', 'welcome', null, 12, 'IconHandStop', 'blue'],
            ['stat_users', 'stat_card', 'user.view', 3, 'IconUsers', 'blue'],
            ['stat_roles', 'stat_card', 'role.view', 3, 'IconKey', 'teal'],
            ['stat_departments', 'stat_card', 'department.view', 3, 'IconSitemap', 'green'],
            ['stat_audit_today', 'stat_card', 'audit_log.view', 3, 'IconHistory', 'orange'],
            ['chart_users_by_role', 'donut_chart', 'user.view', 6, null, null],
            ['chart_activity_7d', 'bar_chart', 'audit_log.view', 6, null, null],
            ['list_recent_activity', 'list', 'audit_log.view', 12, null, null],
        ] as [$code, $type, $p, $w, $icon, $color]) {
            DashboardWidget::updateOrCreate(['code' => $code], [
                'name_key' => "widget.$code", 'widget_type_id' => Lookup::id('widget_type', $type),
                'permission_id' => $perm($p), 'default_width' => $w, 'icon' => $icon, 'color' => $color, 'is_active' => true,
            ]);
        }
    }
}
