<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\Immutable;

class MeetingAttendanceHistory extends Model
{
    use BelongsToOrganization, HasUlids, Immutable;

    protected $table = 'meeting_attendance_history';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime', 'is_correction' => 'boolean'];

    public function from()
    {
        return $this->belongsTo(LookupValue::class, 'from_status_id');
    }

    public function to()
    {
        return $this->belongsTo(LookupValue::class, 'to_status_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
