<?php

namespace Lasabro\Billing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;

class TaxRate extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['rate_percent' => 'decimal:4', 'valid_from' => 'date', 'valid_to' => 'date', 'is_default' => 'boolean', 'verified_at' => 'datetime'];

    public function verification()
    {
        return $this->belongsTo(LookupValue::class, 'verification_status_id');
    }

    public function validOn(string $date): bool
    {
        return $this->valid_from->toDateString() <= $date && ($this->valid_to === null || $this->valid_to->toDateString() >= $date);
    }
}
