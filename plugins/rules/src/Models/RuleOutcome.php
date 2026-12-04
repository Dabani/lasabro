<?php

namespace Lasabro\Rules\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Approvals\Models\ApprovalFlow;
use Lasabro\Core\Support\BelongsToOrganization;

class RuleOutcome extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['value_decimal' => 'decimal:2', 'value_integer' => 'integer', 'value_boolean' => 'boolean'];

    public function flow()
    {
        return $this->belongsTo(ApprovalFlow::class, 'approval_flow_id');
    }

    /** The single typed value this outcome carries. */
    public function value(): mixed
    {
        return $this->approval_flow_id ?? $this->value_text ?? $this->value_decimal ?? $this->value_integer ?? $this->value_boolean;
    }
}
