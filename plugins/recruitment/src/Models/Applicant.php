<?php

namespace Lasabro\Recruitment\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\HasGeneratedCode;

class Applicant extends Model
{
    use HasGeneratedCode;

    protected static string $codeEntity = 'applicant';

    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_applicants';

    protected $guarded = [];

    protected $casts = ['phone' => 'encrypted', 'applied_on' => 'date:Y-m-d', 'retention_until' => 'date:Y-m-d', 'consent_recorded_at' => 'datetime', 'anonymized_at' => 'datetime'];

    protected $hidden = ['phone'];

    public function vacancy()
    {
        return $this->belongsTo(Vacancy::class, 'vacancy_id');
    }

    public function stage()
    {
        return $this->belongsTo(LookupValue::class, 'stage_id');
    }

    public function history()
    {
        return $this->hasMany(ApplicantStageHistory::class, 'applicant_id');
    }

    public function interviews()
    {
        return $this->hasMany(Interview::class, 'applicant_id');
    }

    public function references()
    {
        return $this->hasMany(ReferenceCheck::class, 'applicant_id');
    }

    public function offers()
    {
        return $this->hasMany(Offer::class, 'applicant_id');
    }
}
