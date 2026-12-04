<?php

namespace Lasabro\Approvals\Support;

/** The flow a rule selected and the rule version that selected it (kept on the request for the audit trail). */
final class ResolvedApprovalFlow
{
    public function __construct(public readonly ?string $flowCode, public readonly ?string $ruleVersionId) {}
}
