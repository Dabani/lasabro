<?php

namespace Lasabro\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Support\Declared;
use Lasabro\Core\Support\DeclaredFiles;

/** Creates every permission that an installed plugin declares (resources/permissions.php). Seeders that need the permissions to exist call it. */
class PermissionSeeder extends Seeder
{
    /** code => [group, name] of every declared permission. */
    public static function all(): array
    {
        $all = [];
        foreach (DeclaredFiles::all('permissions') as [$code, $group, $name]) {
            $all[$code] = [$group, $name];
        }

        return $all;
    }

    public function run(): void
    {
        Declared::permissions(DeclaredFiles::all('permissions'), true);
    }
}
