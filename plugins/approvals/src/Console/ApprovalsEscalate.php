<?php

namespace Lasabro\Approvals\Console;

use Illuminate\Console\Command;
use Lasabro\Approvals\Services\ApprovalEngine;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Services\OrganizationContext;

class ApprovalsEscalate extends Command
{
    protected $signature = 'cops:approvals-escalate';

    protected $description = 'Send reminders for approval steps pending longer than their configured hours';

    public function handle(ApprovalEngine $engine): int
    {
        $total = 0;
        foreach (Organization::all() as $org) {
            app(OrganizationContext::class)->resolveForOrganization($org);
            $total += $engine->escalateOverdue();
        }
        $this->info("Escalated $total request(s).");

        return self::SUCCESS;
    }
}
