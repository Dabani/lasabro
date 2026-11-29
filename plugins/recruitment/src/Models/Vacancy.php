<?php

namespace Lasabro\Recruitment\Models;

use App\Models\LookupValue;
use App\Support\BelongsToOrganization;
use App\Support\HasGeneratedCode;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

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
