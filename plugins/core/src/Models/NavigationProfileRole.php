<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

/** The profile a role uses; a role has at most one, so the role id is the key. */
class NavigationProfileRole extends Model
{
    use BelongsToOrganization;

    protected $guarded = [];

    protected $primaryKey = 'role_id';

    protected $keyType = 'string';

    public $incrementing = false;

    public function profile()
    {
        return $this->belongsTo(NavigationProfile::class, 'profile_id');
    }
}
