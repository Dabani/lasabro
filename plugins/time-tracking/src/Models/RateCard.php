<?php

namespace Lasabro\TimeTracking\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class RateCard extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function lines()
    {
        return $this->hasMany(RateCardLine::class)->orderByDesc('effective_from');
    }
}
