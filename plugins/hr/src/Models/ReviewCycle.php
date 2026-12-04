<?php

namespace Lasabro\Hr\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Support\BelongsToOrganization;

class ReviewCycle extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_review_cycles';

    protected $guarded = [];

    protected $casts = ['period_start' => 'date:Y-m-d', 'period_end' => 'date:Y-m-d'];

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }
}
