<?php

namespace Lasabro\Meetings;

use Illuminate\Console\Scheduling\Schedule;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Meetings\Database\Seeders\MeetingBaselineAccessSeeder;
use Lasabro\Meetings\Console\MeetingsFollowups;
use Lasabro\Meetings\Console\MeetingsRemind;
use Lasabro\Meetings\Services\Events\ExpenseApprovalHandler;
use Lasabro\Meetings\Services\Meetings\MinutesApprovalHandler;
use Lasabro\Meetings\Services\Meetings\MinutesChairResolver;

/** Reminder jobs (7a meeting reminders, 7d follow-up reminders), the minutes approval handler and the "meeting_chair" step resolver (7c), the event expense approval handler (7e). */
class MeetingsServiceProvider extends PluginServiceProvider
{
    protected function bootPlugin(): void
    {
        $this->commands([MeetingsRemind::class, MeetingsFollowups::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $s) {
            $s->command('cops:meetings-remind')->everyFiveMinutes()->withoutOverlapping();
            $s->command('cops:meetings-followups')->hourly()->withoutOverlapping();
        });
        config([
            'cops.role_baseline_permissions' => array_merge(config('cops.role_baseline_permissions', []), MeetingBaselineAccessSeeder::CODES),
            'cops.approval_handlers' => array_merge(config('cops.approval_handlers', []), ['meeting_minutes' => MinutesApprovalHandler::class, 'event_expense' => ExpenseApprovalHandler::class]),
            'cops.step_resolvers' => array_merge(config('cops.step_resolvers', []), ['meeting_chair' => MinutesChairResolver::class]),
        ]);
    }
}
