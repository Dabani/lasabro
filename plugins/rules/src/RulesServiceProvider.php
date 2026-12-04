<?php

namespace Lasabro\Rules;

use Illuminate\Console\Scheduling\Schedule;
use Lasabro\Approvals\Contracts\ApprovalRuleResolver;
use Lasabro\Approvals\Models\ApprovalRequest;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Rules\Console\RulesExpire;
use Lasabro\Rules\Models\RuleVersion;
use Lasabro\Rules\Services\RuleActivationHandler;
use Lasabro\Rules\Services\RuleApprovalFlowResolver;

/**
 * Lets the approval engine choose flows from rules, registers the rule-activation approval handler and expires rules every night.
 */
class RulesServiceProvider extends PluginServiceProvider
{
    protected array $commands = [RulesExpire::class];

    protected function registerPlugin(): void
    {
        $this->app->bind(ApprovalRuleResolver::class, RuleApprovalFlowResolver::class);
        config([
            'cops.approval_handlers' => array_merge(config('cops.approval_handlers', []), ['rule_activation' => RuleActivationHandler::class]),
            'cops.approval_permissions' => array_merge(config('cops.approval_permissions', []), ['rule_activation' => 'rules.approve']),
        ]);
    }

    protected function bootPlugin(): void
    {
        ApprovalRequest::resolveRelationUsing('ruleVersion', fn (ApprovalRequest $request) => $request->belongsTo(RuleVersion::class, 'rule_version_id'));
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('cops:rules-expire')->dailyAt('01:15')->withoutOverlapping();
        });
    }
}
