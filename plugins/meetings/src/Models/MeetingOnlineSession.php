<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class MeetingOnlineSession extends Model
{
    use BelongsToOrganization, HasUlids;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['moderator' => 'boolean', 'joined_at' => UtcDateTime::class, 'left_at' => UtcDateTime::class];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invitation()
    {
        return $this->belongsTo(MeetingInvitation::class, 'invitation_id');
    }
}
