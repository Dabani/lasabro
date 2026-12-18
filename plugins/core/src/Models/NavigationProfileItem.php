<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** What one profile changes about one menu item. It belongs to an organization through its profile. */
class NavigationProfileItem extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected $casts = ['is_hidden' => 'boolean', 'reparent' => 'boolean', 'sort_order' => 'integer'];

    public function labels()
    {
        return $this->hasMany(NavigationProfileItemLabel::class, 'profile_item_id');
    }
}
