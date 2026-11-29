<?php

namespace Lasabro\Meetings\Models;

use App\Models\LookupValue;
use App\Models\User;
use App\Support\BelongsToOrganization;
use App\Support\Immutable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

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
