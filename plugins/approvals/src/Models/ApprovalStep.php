<?php

namespace Lasabro\Approvals\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Support\BelongsToOrganization;

class ApprovalStep extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['step_order' => 'integer', 'escalate_after_hours' => 'integer'];

    public function flow()
    {
        return $this->belongsTo(ApprovalFlow::class, 'flow_id');
    }

    public function type()
    {
        return $this->belongsTo(LookupValue::class, 'step_type_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class)->withoutGlobalScopes();
    }
}
