<?php

namespace Lasabro\Recruitment;

use Illuminate\Console\Scheduling\Schedule;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Recruitment\Console\HrRetentionReview;
use Lasabro\Recruitment\Services\RequisitionApprovalHandler;
use Lasabro\Recruitment\Services\SelectionApprovalHandler;

/**
 * Requisition and selection approval handlers and permissions, the code prefixes of requisitions, vacancies, applicants and offers, and the daily retention review of applicant data.
 */
class RecruitmentServiceProvider extends PluginServiceProvider
{
    protected array $commands = [HrRetentionReview::class];

    protected function bootPlugin(): void
    {
        config([
            'cops.approval_handlers' => array_merge(config('cops.approval_handlers', []), ['workforce_requisition' => RequisitionApprovalHandler::class, 'applicant_selection' => SelectionApprovalHandler::class]),
            'cops.approval_permissions' => array_merge(config('cops.approval_permissions', []), ['workforce_requisition' => 'hr.requisition.approve', 'applicant_selection' => 'hr.selection.approve']),
            'cops.code_prefixes' => array_merge(config('cops.code_prefixes', []), ['requisition' => 'REQ', 'vacancy' => 'VAC', 'applicant' => 'APL', 'offer' => 'OFR']),
        ]);
        $this->callAfterResolving(Schedule::class, function (Schedule $s) {
            $s->command('cops:hr-retention-review')->dailyAt('06:30')->withoutOverlapping();
        });
    }
}
