<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Model;

/** One translation of a custom item's label. Keyed by (menu_item_id, language_id): create and delete, do not save() an existing row. */
class MenuItemLabel extends Model
{
    protected $guarded = [];

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;
}
