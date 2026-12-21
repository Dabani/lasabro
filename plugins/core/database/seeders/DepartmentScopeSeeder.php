<?php

namespace Lasabro\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;

/** The scope permissions of the administrator. The Department access screen is declared in resources/navigation.php. */
class DepartmentScopeSeeder extends Seeder
{
    public function run(): void
    {
        Declared::grant([
            'admin' => ['scope.manage', 'scope.organization'],
        ]);
    }
}
