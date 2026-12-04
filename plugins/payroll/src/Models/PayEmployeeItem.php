<?php

namespace Lasabro\Payroll\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Hr\Models\Employee;

class PayEmployeeItem extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'pay_employee_items';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'valid_from' => 'date:Y-m-d', 'valid_to' => 'date:Y-m-d', 'verified_at' => UtcDateTime::class];

    public function component()
    {
        return $this->belongsTo(PayComponent::class, 'component_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function verification()
    {
        return $this->belongsTo(LookupValue::class, 'verification_status_id');
    }

    public function preparer()
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }
}
