<?php

namespace Lasabro\Attendance\Services;

/** Default until the leave module exists: no approved leave. */
class NullLeaveLookup implements LeaveLookup
{
    public function onApprovedLeave(string $employeeId, string $date): bool
    {
        return false;
    }
}
