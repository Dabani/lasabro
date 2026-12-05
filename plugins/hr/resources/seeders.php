<?php

use Lasabro\Hr\Database\Seeders\HrEmployeeSeeder;
use Lasabro\Hr\Database\Seeders\HrSeeder;

/** Seeders run once, in this order, when the plugin is first activated (skipped with --adopt). */
return [HrEmployeeSeeder::class, HrSeeder::class];
