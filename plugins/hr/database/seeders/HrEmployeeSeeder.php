<?php

namespace Lasabro\Hr\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;

/** Employee master: the people menu and default role grants. */
class HrEmployeeSeeder extends Seeder
{
    public function run(): void
    {
        Declared::grant([
            'team_leader' => ['employee.view'],
            'manager' => ['employee.view'],
            'admin' => ['employee.view', 'employee.manage', 'employee.manage_sensitive', 'employee.view_sensitive'],
        ]);
    }
}
