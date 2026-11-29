<?php

namespace Lasabro\TimeTracking\Models;

use App\Models\LookupValue;
use App\Models\User;
use App\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Projects\Models\Task;

class RateCardLine extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['hourly_rate' => 'decimal:2', 'effective_from' => 'date', 'effective_to' => 'date'];

    public function scope()
    {
        return $this->belongsTo(LookupValue::class, 'scope_id');
    }

    public function projectRole()
    {
        return $this->belongsTo(LookupValue::class, 'project_role_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
