<?php

namespace App\Console\Commands;

use App\Contracts\DeadlineCheck;
use App\Support\Extensions;
use Illuminate\Console\Command;

class CheckDeadlines extends Command
{
    protected $signature = 'ops:check-deadlines';

    protected $description = 'Alert on breached incident response targets and overdue equipment returns (each alert is sent once).';

    public function handle(): int
    {
        $n = 0;
        foreach (app(Extensions::class)->all(DeadlineCheck::class) as $check) {
            $n += $check->run();
        }

        $this->info("Sent {$n} deadline alert(s).");

        return self::SUCCESS;
    }
}
