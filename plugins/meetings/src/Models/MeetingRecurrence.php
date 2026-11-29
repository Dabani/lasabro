<?php

namespace Lasabro\Meetings\Models;

use App\Models\LookupValue;
use App\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class MeetingRecurrence extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['ends_on' => 'date', 'interval_count' => 'integer', 'occurrences' => 'integer'];

    public function frequency()
    {
        return $this->belongsTo(LookupValue::class, 'frequency_id');
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class, 'recurrence_id')->orderBy('starts_at');
    }
}
