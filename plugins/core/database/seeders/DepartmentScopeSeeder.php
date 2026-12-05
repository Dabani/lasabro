<?php

namespace Lasabro\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;

/** Department access screen and the scope permissions of the administrator. */
class DepartmentScopeSeeder extends Seeder
{
    public function run(): void
    {
        Declared::menu([
            ['admin.dept_access', 'admin.access', 'IconSitemap', '/admin/department-access', 'scope.manage', 3],
        ]);
        Declared::grant([
            'admin' => ['scope.manage', 'scope.organization'],
        ]);
    }
}
