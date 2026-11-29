<?php

namespace Lasabro\Hr\Console;

use Illuminate\Console\Command;
use Lasabro\Hr\Services\HrReminders;

class HrSendReminders extends Command
{
    protected $signature = 'cops:hr-reminders';

    protected $description = 'Send probation-end and contract-expiry reminders';

    public function handle(HrReminders $r): int
    {
        $this->info($r->run().' notification(s) sent.');

        return self::SUCCESS;
    }
}
