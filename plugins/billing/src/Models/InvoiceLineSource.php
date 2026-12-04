<?php

namespace Lasabro\Billing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\TimeTracking\Models\TimeEntry;

class InvoiceLineSource extends Model
{
    use BelongsToOrganization, HasUlids;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['hourly_rate' => 'decimal:2', 'seconds' => 'integer'];

    public function timeEntry()
    {
        return $this->belongsTo(TimeEntry::class);
    }
}
