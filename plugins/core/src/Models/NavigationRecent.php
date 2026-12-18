<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

/** The last time one person opened a page in one organization. */
class NavigationRecent extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['visited_at' => 'datetime'];
}
