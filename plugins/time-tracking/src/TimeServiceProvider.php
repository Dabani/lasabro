<?php

namespace Lasabro\TimeTracking;

use Illuminate\Console\Scheduling\Schedule;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\TimeTracking\Console\TimersAutoStop;
use Lasabro\TimeTracking\Services\TimesheetApprovalHandler;

/** Timesheet approval handler and the timer auto-stop job. */
class TimeServiceProvider extends PluginServiceProvider
{
    protected function bootPlugin(): void
    {
        config(['cops.approval_handlers' => array_merge(config('cops.approval_handlers', []), ['timesheet' => TimesheetApprovalHandler::class])]);
        $this->commands([TimersAutoStop::class]);
        $this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('cops:timers-autostop')->everyFiveMinutes()->withoutOverlapping());
    }
}
