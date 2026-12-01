<?php

namespace Lasabro\Payroll;

use Lasabro\Framework\PluginServiceProvider;

/** The code prefix of payroll runs (PAY-0001). */
class PayrollServiceProvider extends PluginServiceProvider
{
    protected function bootPlugin(): void
    {
        config(['cops.code_prefixes' => array_merge(config('cops.code_prefixes', []), ['pay_run' => 'PAY'])]);
    }
}
