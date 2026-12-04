<?php

namespace Lasabro\Approvals\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\HasGeneratedCode;

class ApprovalFlow extends Model
{
    use HasGeneratedCode;

    protected static string $codeEntity = 'approval_flow';

    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'effective_from' => 'date', 'effective_to' => 'date', 'version' => 'integer'];

    public function steps()
    {
        return $this->hasMany(ApprovalStep::class, 'flow_id')->orderBy('step_order');
    }

    public function subjectType()
    {
        return $this->belongsTo(LookupValue::class, 'subject_type_id');
    }
}
