<?php

namespace Lasabro\Rules\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;

/** Rules menu and default role grants. */
class RulesSeeder extends Seeder
{
    public function run(): void
    {
        Declared::menu([
            ['admin.rules', 'admin.system', 'IconScale', '/admin/rules', 'rules.view', 3],
        ]);
        Declared::grant([
            'manager' => ['rules.view', 'rules.approve'],
            'admin' => ['rules.view', 'rules.configure', 'rules.approve', 'rules.signoff'],
        ]);
    }
}
