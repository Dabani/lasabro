<?php

namespace Lasabro\Meetings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class EventExpense extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['expense_date' => 'date', 'amount' => 'decimal:2', 'over_budget' => 'boolean', 'submitted_at' => UtcDateTime::class, 'decided_at' => UtcDateTime::class];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function category()
    {
        return $this->belongsTo(LookupValue::class, 'category_id');
    }

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
