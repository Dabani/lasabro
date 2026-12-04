<?php

namespace Lasabro\ServiceDesk\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class AccessGrant extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['granted_at' => 'datetime', 'expires_on' => 'date', 'last_reviewed_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function resource()
    {
        return $this->belongsTo(LookupValue::class, 'resource_id');
    }

    public function level()
    {
        return $this->belongsTo(LookupValue::class, 'access_level_id');
    }

    public function grantedBy()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function revokedBy()
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /** active | expired | revoked */
    public function state(): string
    {
        if ($this->revoked_at) {
            return 'revoked';
        }
        if ($this->expires_on && $this->expires_on->isPast() && ! $this->expires_on->isToday()) {
            return 'expired';
        }

        return 'active';
    }
}
