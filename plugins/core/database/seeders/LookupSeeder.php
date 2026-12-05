<?php

namespace Lasabro\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;
use Lasabro\Core\Support\DeclaredFiles;

/** Brings every lookup that an installed plugin declares (resources/lookups.php) to its defaults. Used by a fresh `db:seed`. */
class LookupSeeder extends Seeder
{
    public function run(): void
    {
        Declared::lookups(DeclaredFiles::all('lookups'), true);
    }
}
