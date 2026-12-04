<?php

namespace Lasabro\Attendance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

/** A place people may clock in from: a circle on the map. */
class AttendanceSite extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_attendance_sites';

    protected $guarded = [];

    protected $casts = ['radius_meters' => 'integer', 'is_active' => 'boolean'];
}
