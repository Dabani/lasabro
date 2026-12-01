<?php

namespace Lasabro\Attendance\Models;

use App\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Hr\Models\Employee;

class ScheduleAssignment extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_schedule_assignments';

    protected $guarded = [];

    protected $casts = ['effective_from' => 'date:Y-m-d'];

    public function schedule()
    {
        return $this->belongsTo(WorkSchedule::class, 'schedule_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
