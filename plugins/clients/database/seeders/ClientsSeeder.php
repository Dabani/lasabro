<?php

namespace Lasabro\Clients\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;

/** Clients menu and default role grants. */
class ClientsSeeder extends Seeder
{
    public function run(): void
    {
        Declared::menu([
            ['clients', null, 'IconBuildingStore', '/clients', 'client.view', 45],
        ]);
        Declared::grant([
            'team_leader' => ['client.view'],
            'manager' => ['client.view', 'client.manage'],
            'admin' => ['client.view', 'client.manage'],
        ]);
    }
}
