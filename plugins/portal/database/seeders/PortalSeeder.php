<?php

namespace Lasabro\Portal\Database\Seeders;

use Illuminate\Database\Seeder;

/** Portal seeding. The staff menu entry for portal administration is declared in resources/navigation.php. Portal switches stay OFF until enabled per client or project. */
class PortalSeeder extends Seeder
{
    public function run(): void
    {
        // The Client portal menu row is declared in resources/navigation.php. The class is kept so the seeder lists that name it keep working.
    }
}
