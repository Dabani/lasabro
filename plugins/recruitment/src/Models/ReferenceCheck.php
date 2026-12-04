<?php

namespace Lasabro\Recruitment\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;

class ReferenceCheck extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_reference_checks';

    protected $guarded = [];

    protected $casts = ['checked_on' => 'date:Y-m-d'];

    public function result()
    {
        return $this->belongsTo(LookupValue::class, 'result_id');
    }
}
