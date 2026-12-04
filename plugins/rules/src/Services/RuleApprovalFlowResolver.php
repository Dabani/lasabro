<?php

namespace Lasabro\Rules\Services;

use Lasabro\Approvals\Contracts\ApprovalRuleResolver;
use Lasabro\Approvals\Support\ResolvedApprovalFlow;

/** Lets the approval engine pick its flow from the active rules (domain "approval", outcome "approval_flow"). */
class RuleApprovalFlowResolver implements ApprovalRuleResolver
{
    public function __construct(private RuleResolver $rules) {}

    public function flowFor(array $attributes, ?string $organizationId): ?ResolvedApprovalFlow
    {
        $resolved = $this->rules->resolve('approval', $attributes, null, null, $organizationId);

        return $resolved ? new ResolvedApprovalFlow($resolved->get('approval_flow'), $resolved->versionId) : null;
    }
}
