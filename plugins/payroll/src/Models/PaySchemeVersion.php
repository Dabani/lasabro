<?php

namespace Lasabro\Payroll\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class PaySchemeVersion extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'pay_scheme_versions';

    protected $guarded = [];

    protected $casts = ['employee_rate' => 'decimal:6', 'employer_rate' => 'decimal:6', 'base_cap' => 'decimal:2', 'valid_from' => 'date:Y-m-d', 'valid_to' => 'date:Y-m-d', 'verified_at' => UtcDateTime::class];

    public function scheme()
    {
        return $this->belongsTo(PayScheme::class, 'scheme_id');
    }

    public function brackets()
    {
        return $this->hasMany(PayTaxBracket::class, 'version_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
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
