<?php

namespace Lasabro\Projects\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class TaskComment extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
