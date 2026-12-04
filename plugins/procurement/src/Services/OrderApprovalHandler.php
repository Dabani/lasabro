<?php

namespace Lasabro\Procurement\Services;

use Lasabro\Approvals\Models\ApprovalRequest;
use Lasabro\Approvals\Services\ApprovalOutcomeHandler;

/** Approval subject "purchase_order": the outcome is applied by OrderService. */
class OrderApprovalHandler implements ApprovalOutcomeHandler
{
    public function __construct(private OrderService $svc) {}

    public function approved(ApprovalRequest $r): void { $this->svc->outcome($r->subject_id, 'approved', $r); }
    public function rejected(ApprovalRequest $r): void { $this->svc->outcome($r->subject_id, 'rejected', $r); }
    public function returned(ApprovalRequest $r): void { $this->svc->outcome($r->subject_id, 'returned', $r); }
    public function cancelled(ApprovalRequest $r): void { $this->svc->outcome($r->subject_id, 'cancelled', $r); }
}
