<?php

use Lasabro\ServiceDesk\Database\Seeders\ServiceDeskSeeder;
use Lasabro\ServiceDesk\Database\Seeders\ServiceDeskRolesSeeder;
use Lasabro\ServiceDesk\Database\Seeders\ITOperationsSeeder;
use Lasabro\ServiceDesk\Database\Seeders\ServiceDeskFilesBotSeeder;

/** Seeders run once, in this order, when the plugin is first activated (skipped with --adopt). */
return [ServiceDeskSeeder::class, ServiceDeskRolesSeeder::class, ITOperationsSeeder::class, ServiceDeskFilesBotSeeder::class];
