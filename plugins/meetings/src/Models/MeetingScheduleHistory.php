<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\Immutable;

/** What the schedule was before a change. Rows are never edited or removed. */
class MeetingScheduleHistory extends Model
{
    use BelongsToOrganization, HasUlids, Immutable;

    protected $table = 'meeting_schedule_history';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['old_starts_at' => UtcDateTime::class, 'old_ends_at' => UtcDateTime::class, 'created_at' => 'datetime'];

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function oldRoom()
    {
        return $this->belongsTo(MeetingRoom::class, 'old_room_id');
    }
}
