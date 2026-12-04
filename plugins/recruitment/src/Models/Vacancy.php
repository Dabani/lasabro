<?php

namespace Lasabro\Recruitment\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\HasGeneratedCode;

class Vacancy extends Model
{
    use HasGeneratedCode;

    protected static string $codeEntity = 'vacancy';

    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_vacancies';

    protected $guarded = [];

    protected $casts = ['opened_on' => 'date:Y-m-d', 'closes_on' => 'date:Y-m-d'];

    public function requisition()
    {
        return $this->belongsTo(Requisition::class, 'requisition_id');
    }

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function applicants()
    {
        return $this->hasMany(Applicant::class, 'vacancy_id');
    }
}
