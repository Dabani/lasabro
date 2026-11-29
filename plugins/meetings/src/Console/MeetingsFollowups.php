<?php

namespace Lasabro\Meetings\Console;

use Illuminate\Console\Command;
use Lasabro\Meetings\Services\Meetings\FollowUpReminders;

class MeetingsFollowups extends Command
{
    protected $signature = 'cops:meetings-followups';

    protected $description = 'Remind owners of meeting resolutions and action items that are due soon or overdue';

    public function handle(FollowUpReminders $r): int
    {
        $this->info($r->run().' notice(s) sent.');

        return self::SUCCESS;
    }
}
