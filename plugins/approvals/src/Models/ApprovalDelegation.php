<?php

namespace Lasabro\Approvals\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class ApprovalDelegation extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['valid_from' => 'date', 'valid_to' => 'date', 'is_active' => 'boolean'];

    public function delegator()
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    public function delegate()
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }
}
