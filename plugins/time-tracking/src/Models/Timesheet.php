<?php

namespace Lasabro\TimeTracking\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class Timesheet extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['week_start' => 'date:Y-m-d', 'submitted_at' => 'datetime', 'approved_at' => 'datetime', 'total_seconds' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function entries()
    {
        return $this->hasMany(TimeEntry::class);
    }
}
