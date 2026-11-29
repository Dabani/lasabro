<?php

namespace Lasabro\Hr\Observers;

use Lasabro\Hr\Models\Employee;
use Lasabro\Hr\Services\EmploymentService;

/** Every new employee starts their history with a "hire" row. */
class EmployeeObserver
{
    public function created(Employee $e): void
    {
        app(EmploymentService::class)->recordHire($e);
    }
}
