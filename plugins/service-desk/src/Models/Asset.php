<?php

namespace Lasabro\ServiceDesk\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\Department;
use Lasabro\Core\Models\Location;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class Asset extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['purchase_date' => 'date', 'warranty_expires_on' => 'date', 'purchase_cost' => 'decimal:2'];

    public function type()
    {
        return $this->belongsTo(LookupValue::class, 'type_id');
    }

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function condition()
    {
        return $this->belongsTo(LookupValue::class, 'condition_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class)->withoutGlobalScopes();
    }

    public function location()
    {
        return $this->belongsTo(Location::class)->withoutGlobalScopes();
    }

    public function events()
    {
        return $this->hasMany(AssetEvent::class);
    }
}
