<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Support\BelongsToOrganization;

class MeetingRoomBooking extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['starts_at' => UtcDateTime::class, 'ends_at' => UtcDateTime::class, 'released_at' => UtcDateTime::class];

    public function room()
    {
        return $this->belongsTo(MeetingRoom::class, 'room_id');
    }

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }
}
