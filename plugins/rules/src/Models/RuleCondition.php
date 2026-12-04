<?php

namespace Lasabro\Rules\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;

class RuleCondition extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['value_decimal' => 'decimal:2', 'value_decimal_to' => 'decimal:2'];

    public function attribute()
    {
        return $this->belongsTo(LookupValue::class, 'attribute_id');
    }

    public function operator()
    {
        return $this->belongsTo(LookupValue::class, 'operator_id');
    }
}
