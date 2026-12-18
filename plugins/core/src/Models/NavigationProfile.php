<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

/** A named set of overrides on top of the system navigation, or on top of another profile. */
class NavigationProfile extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['version' => 'integer'];

    public function items()
    {
        return $this->hasMany(NavigationProfileItem::class, 'profile_id');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'navigation_profile_roles', 'profile_id', 'role_id');
    }

    public function base()
    {
        return $this->belongsTo(self::class, 'base_profile_id');
    }
}
