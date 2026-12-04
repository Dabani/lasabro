<?php

namespace Lasabro\Recruitment\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Hr\Models\Employee;

class OnboardingItem extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_onboarding_items';

    protected $guarded = [];

    protected $casts = ['due_on' => 'date:Y-m-d', 'done_at' => 'datetime'];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
