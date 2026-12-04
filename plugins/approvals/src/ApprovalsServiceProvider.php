<?php

namespace Lasabro\Approvals;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Lasabro\Approvals\Console\ApprovalsEscalate;
use Lasabro\Approvals\Events\ApprovalFinalised;
use Lasabro\Approvals\Services\OutcomeDispatcher;
use Lasabro\Framework\PluginServiceProvider;

/**
 * Routes the outcome of a finished approval to the handler of its subject type and escalates overdue steps every hour.
 */
class ApprovalsServiceProvider extends PluginServiceProvider
{
    protected array $commands = [ApprovalsEscalate::class];

    protected function bootPlugin(): void
    {
        Event::listen(ApprovalFinalised::class, [OutcomeDispatcher::class, 'handle']);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('cops:approvals-escalate')->hourly()->withoutOverlapping();
        });
    }
}
