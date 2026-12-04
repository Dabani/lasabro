<?php

namespace Lasabro\Attendance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Hr\Models\Employee;

class AttendanceCorrection extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_attendance_corrections';

    protected $guarded = [];

    protected $casts = ['work_date' => 'date:Y-m-d', 'requested_in_at' => UtcDateTime::class, 'requested_out_at' => UtcDateTime::class, 'decided_at' => UtcDateTime::class];

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
