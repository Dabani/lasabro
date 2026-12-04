<?php

namespace Lasabro\Approvals\Contracts;

use Lasabro\Approvals\Support\ResolvedApprovalFlow;

/**
 * Lets a plugin that owns business rules (Lasabro.Rules) choose the approval flow of a request. The engine works without one:
 * it then uses the flow configured for the subject type, or the safe default flow.
 */
interface ApprovalRuleResolver
{
    /**
     * @param  array<string, mixed>  $attributes  subject_type, amount, department and any extra attribute of the request
     * @return ResolvedApprovalFlow|null null when no active rule applies
     */
    public function flowFor(array $attributes, ?string $organizationId): ?ResolvedApprovalFlow;
}
