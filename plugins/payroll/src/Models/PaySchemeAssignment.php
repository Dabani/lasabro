<?php

namespace Lasabro\Payroll\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Hr\Models\Employee;

class PaySchemeAssignment extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'pay_scheme_assignments';

    protected $guarded = [];

    protected $casts = ['applies' => 'boolean', 'valid_from' => 'date:Y-m-d', 'valid_to' => 'date:Y-m-d', 'verified_at' => UtcDateTime::class];

    public function scheme()
    {
        return $this->belongsTo(PayScheme::class, 'scheme_id');
    }

    public function category()
    {
        return $this->belongsTo(LookupValue::class, 'category_id');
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
