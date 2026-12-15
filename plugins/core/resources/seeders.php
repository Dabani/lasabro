<?php

use Lasabro\Core\Database\Seeders\DepartmentScopeSeeder;
use Lasabro\Core\Database\Seeders\LanguageSeeder;
use Lasabro\Core\Database\Seeders\LookupSeeder;
use Lasabro\Core\Database\Seeders\MenuAndWidgetSeeder;
use Lasabro\Core\Database\Seeders\PermissionSeeder;

// Order matters: the menu and widget seeder needs the lookups and permissions, and every plugin that activates after Core needs all four.
return [LanguageSeeder::class, LookupSeeder::class, PermissionSeeder::class, MenuAndWidgetSeeder::class, DepartmentScopeSeeder::class];
