<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\Location;
use Lasabro\Core\Support\BelongsToOrganization;

class MeetingRoom extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'capacity' => 'integer'];

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function bookings()
    {
        return $this->hasMany(MeetingRoomBooking::class, 'room_id');
    }
}
