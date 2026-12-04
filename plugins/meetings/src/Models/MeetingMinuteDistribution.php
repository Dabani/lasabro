<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Support\BelongsToOrganization;

class MeetingMinuteDistribution extends Model
{
    use BelongsToOrganization, HasUlids;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['notified_at' => UtcDateTime::class, 'downloaded_at' => UtcDateTime::class];
}
