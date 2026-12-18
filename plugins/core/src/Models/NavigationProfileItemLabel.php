<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Model;

/** One translated label of a profile override. Keyed by (profile_item_id, language_id): create and delete, do not save() an existing row. */
class NavigationProfileItemLabel extends Model
{
    protected $guarded = [];

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;
}
