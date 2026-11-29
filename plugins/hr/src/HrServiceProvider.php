<?php

namespace Lasabro\Hr;

use Illuminate\Console\Scheduling\Schedule;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Hr\Console\HrApplyEffective;
use Lasabro\Hr\Console\HrSendReminders;
use Lasabro\Hr\Models\Employee;
use Lasabro\Hr\Observers\EmployeeObserver;
use Lasabro\Hr\Services\EmploymentApprovalHandler;

/**
 * Employment approval handler and permission, grade and position code prefixes, the employee observer, and the daily HR jobs.
 */
class HrServiceProvider extends PluginServiceProvider
{
    protected array $commands = [HrApplyEffective::class, HrSendReminders::class];

    protected function bootPlugin(): void
    {
        config([
            'cops.approval_handlers' => array_merge(config('cops.approval_handlers', []), ['employment_change' => EmploymentApprovalHandler::class]),
            'cops.approval_permissions' => array_merge(config('cops.approval_permissions', []), ['employment_change' => 'hr.approve']),
            'cops.code_prefixes' => array_merge(config('cops.code_prefixes', []), ['hr_grade' => 'GRD', 'hr_position' => 'POS']),
        ]);
        Employee::observe(EmployeeObserver::class);
        $this->callAfterResolving(Schedule::class, function (Schedule $s) {
            $s->command('cops:hr-apply-effective')->dailyAt('00:10')->withoutOverlapping();
            $s->command('cops:hr-reminders')->dailyAt('07:00')->withoutOverlapping();
        });
    }
}
