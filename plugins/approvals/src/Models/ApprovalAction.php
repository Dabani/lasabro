<?php

namespace Lasabro\Approvals\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\Immutable;

class ApprovalAction extends Model
{
    use BelongsToOrganization, HasUlids, Immutable;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['acted_at' => 'datetime', 'step_order' => 'integer'];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function onBehalfOf()
    {
        return $this->belongsTo(User::class, 'on_behalf_of_id');
    }

    public function decision()
    {
        return $this->belongsTo(LookupValue::class, 'decision_id');
    }
}
