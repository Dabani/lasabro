<?php

namespace Lasabro\Attendance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class ShiftOverride extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_shift_overrides';

    protected $guarded = [];

    protected $casts = ['work_date' => 'date:Y-m-d'];

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }
}
