<?php

namespace Lasabro\Attendance\Console;

use Illuminate\Console\Command;
use Lasabro\Attendance\Services\AttendanceService;

class HrAttendanceClose extends Command
{
    protected $signature = 'cops:hr-attendance-close';

    protected $description = 'Bring the last two completed days of attendance up to date (detects absences)';

    public function handle(AttendanceService $svc): int
    {
        $this->info($svc->closeRecentDays().' employee(s) processed.');

        return self::SUCCESS;
    }
}
