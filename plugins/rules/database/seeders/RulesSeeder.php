<?php

namespace Lasabro\Rules\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;

/** Rules menu and default role grants. */
class RulesSeeder extends Seeder
{
    public function run(): void
    {
        Declared::grant([
            'manager' => ['rules.view', 'rules.approve'],
            'admin' => ['rules.view', 'rules.configure', 'rules.approve', 'rules.signoff'],
        ]);
    }
}
