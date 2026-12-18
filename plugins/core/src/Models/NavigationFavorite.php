<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

/** A page one person pinned in one organization. */
class NavigationFavorite extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['sort_order' => 'integer'];
}
