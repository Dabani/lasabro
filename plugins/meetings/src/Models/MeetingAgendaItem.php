<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class MeetingAgendaItem extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['is_confidential' => 'boolean', 'position' => 'integer', 'duration_minutes' => 'integer'];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    public function presenter()
    {
        return $this->belongsTo(User::class, 'presenter_id');
    }

    public function priority()
    {
        return $this->belongsTo(LookupValue::class, 'priority_id');
    }
}
