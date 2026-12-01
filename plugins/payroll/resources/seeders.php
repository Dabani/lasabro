<?php

use Lasabro\Payroll\Database\Seeders\HrPayrollSeeder;
use Lasabro\Payroll\Database\Seeders\HrPayrollRunSeeder;
use Lasabro\Payroll\Database\Seeders\HrPayrollExportSeeder;

/** Seeders run once, in this order, when the plugin is first activated (skipped with --adopt). */
return [HrPayrollSeeder::class, HrPayrollRunSeeder::class, HrPayrollExportSeeder::class];
