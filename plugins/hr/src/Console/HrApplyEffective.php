<?php

namespace Lasabro\Hr\Console;

use Illuminate\Console\Command;
use Lasabro\Hr\Services\EmploymentService;

class HrApplyEffective extends Command
{
    protected $signature = 'cops:hr-apply-effective';

    protected $description = 'Apply approved employment changes whose effective date has arrived';

    public function handle(EmploymentService $svc): int
    {
        $this->info($svc->applyDue().' employee record(s) brought up to date.');

        return self::SUCCESS;
    }
}
