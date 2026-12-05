<?php

namespace Lasabro\Hr\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;

/** Employee master: the people menu and default role grants. */
class HrEmployeeSeeder extends Seeder
{
    public function run(): void
    {
        Declared::menu([
            ['people', null, 'IconUsersGroup', null, null, 40],
            ['people.employees', 'people', 'IconId', '/hr/employees', 'employee.view', 1],
        ]);
        Declared::grant([
            'team_leader' => ['employee.view'],
            'manager' => ['employee.view'],
            'admin' => ['employee.view', 'employee.manage', 'employee.manage_sensitive', 'employee.view_sensitive'],
        ]);
    }
}
