<?php

namespace Lasabro\Meetings\Models;

use App\Casts\UtcDateTime;
use App\Models\LookupValue;
use App\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class MeetingPoll extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['multiple' => 'boolean', 'anonymous' => 'boolean', 'guests_vote' => 'boolean', 'max_choices' => 'integer', 'closed_at' => UtcDateTime::class];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function agendaItem()
    {
        return $this->belongsTo(MeetingAgendaItem::class, 'agenda_item_id');
    }

    public function options()
    {
        return $this->hasMany(MeetingPollOption::class, 'poll_id')->orderBy('position');
    }

    public function voters()
    {
        return $this->hasMany(MeetingPollVoter::class, 'poll_id');
    }

    public function votes()
    {
        return $this->hasMany(MeetingPollVote::class, 'poll_id');
    }
}
