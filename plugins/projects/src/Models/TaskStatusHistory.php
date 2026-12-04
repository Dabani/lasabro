<?php

namespace Lasabro\Projects\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\Immutable;

class TaskStatusHistory extends Model
{
    use BelongsToOrganization, HasUlids, Immutable;

    protected $table = 'task_status_history';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];

    public function from()
    {
        return $this->belongsTo(LookupValue::class, 'from_status_id');
    }

    public function to()
    {
        return $this->belongsTo(LookupValue::class, 'to_status_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
