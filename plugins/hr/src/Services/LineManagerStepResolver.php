<?php

namespace Lasabro\Hr\Services;

use Illuminate\Support\Collection;
use Lasabro\Approvals\Models\ApprovalRequest;
use Lasabro\Approvals\Models\ApprovalStep;
use Lasabro\Core\Models\User;
use Lasabro\Hr\Models\Employee;

/** Approval step type "line_manager": the active user account of the requester's manager. Registered in cops.step_resolvers. */
class LineManagerStepResolver
{
    /** @return Collection<int, User> */
    public function users(ApprovalRequest $request, ApprovalStep $step): Collection
    {
        $manager = Employee::where('user_id', $request->requester_id)->first()?->manager;

        return $manager?->user_id
            ? User::query()->whereHas('status', fn ($s) => $s->where('code', 'active'))->whereKey($manager->user_id)->get()
            : collect();
    }
}
