<?php

namespace Lasabro\Recruitment\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Hr\Models\Employee;

class Scorecard extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_scorecards';

    protected $guarded = [];

    protected $casts = ['score' => 'integer', 'submitted_at' => 'datetime'];

    public function interview()
    {
        return $this->belongsTo(Interview::class, 'interview_id');
    }

    public function panelist()
    {
        return $this->belongsTo(Employee::class, 'panelist_employee_id');
    }

    public function recommendation()
    {
        return $this->belongsTo(LookupValue::class, 'recommendation_id');
    }
}
