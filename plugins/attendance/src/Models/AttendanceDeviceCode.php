<?php

namespace Lasabro\Attendance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Hr\Models\Employee;

/** The number a biometric device or badge reader uses for an employee. */
class AttendanceDeviceCode extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_attendance_device_codes';

    protected $guarded = [];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
