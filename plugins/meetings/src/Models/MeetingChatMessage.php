<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class MeetingChatMessage extends Model
{
    use BelongsToOrganization, HasUlids;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => UtcDateTime::class, 'removed_at' => UtcDateTime::class];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invitation()
    {
        return $this->belongsTo(MeetingInvitation::class, 'invitation_id');
    }

    public function displayName(): string
    {
        return $this->user?->name ?? (string) $this->invitation?->guest_name;
    }
}
