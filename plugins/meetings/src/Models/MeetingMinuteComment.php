<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class MeetingMinuteComment extends Model
{
    use BelongsToOrganization, HasUlids;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => UtcDateTime::class, 'resolved_at' => UtcDateTime::class];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function version()
    {
        return $this->belongsTo(MeetingMinuteVersion::class, 'version_id');
    }
}
