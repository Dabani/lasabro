<?php

namespace Lasabro\Attendance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Support\BelongsToOrganization;

class AttendancePeriod extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_attendance_periods';

    protected $guarded = [];

    protected $casts = ['month' => 'date:Y-m-d', 'validated_at' => UtcDateTime::class, 'reopened_at' => UtcDateTime::class];
}
