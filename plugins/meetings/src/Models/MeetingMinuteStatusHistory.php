<?php

namespace Lasabro\Meetings\Models;

use App\Models\LookupValue;
use App\Models\User;
use App\Support\BelongsToOrganization;
use App\Support\Immutable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class MeetingMinuteStatusHistory extends Model
{
    use BelongsToOrganization, HasUlids, Immutable;

    protected $table = 'meeting_minute_status_history';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];

    public function to()
    {
        return $this->belongsTo(LookupValue::class, 'to_status_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
