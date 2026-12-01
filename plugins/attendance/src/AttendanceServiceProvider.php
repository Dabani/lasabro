<?php

namespace Lasabro\Attendance;

use Illuminate\Console\Scheduling\Schedule;
use Lasabro\Attendance\Console\HrAttendanceClose;
use Lasabro\Attendance\Services\CorrectionApprovalHandler;
use Lasabro\Attendance\Services\LeaveLookup;
use Lasabro\Attendance\Services\NullLeaveLookup;
use Lasabro\Framework\PluginServiceProvider;

/**
 * Attendance correction approval handler and permission, the shift code prefix, the default leave lookup (Lasabro.Leave replaces it) and the daily absence close.
 */
class AttendanceServiceProvider extends PluginServiceProvider
{
    protected array $commands = [HrAttendanceClose::class];

    protected function bootPlugin(): void
    {
        config([
            'cops.approval_handlers' => array_merge(config('cops.approval_handlers', []), ['attendance_correction' => CorrectionApprovalHandler::class]),
            'cops.approval_permissions' => array_merge(config('cops.approval_permissions', []), ['attendance_correction' => 'hr.attendance.approve']),
            'cops.code_prefixes' => array_merge(config('cops.code_prefixes', []), ['shift' => 'SHF']),
        ]);
        $this->app->bindIf(LeaveLookup::class, NullLeaveLookup::class);       // Lasabro.Leave rebinds this to its own implementation
        $this->callAfterResolving(Schedule::class, function (Schedule $s) {
            $s->command('cops:hr-attendance-close')->dailyAt('02:30')->withoutOverlapping();     // UTC: detects absences of the last completed days
        });
    }
}
