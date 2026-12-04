<?php

namespace Lasabro\Archive\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\Location;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class InventoryCount extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'inventory_counts';

    protected $guarded = [];

    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime'];

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function starter()
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function location()
    {
        return $this->belongsTo(Location::class)->withoutGlobalScopes();
    }

    public function items()
    {
        return $this->hasMany(InventoryCountItem::class, 'count_id');
    }
}
