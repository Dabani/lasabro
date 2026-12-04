<?php

namespace Lasabro\Recruitment\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;

class ApplicantStageHistory extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_applicant_stage_history';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime'];

    public function fromStage()
    {
        return $this->belongsTo(LookupValue::class, 'from_stage_id');
    }

    public function toStage()
    {
        return $this->belongsTo(LookupValue::class, 'to_stage_id');
    }
}
