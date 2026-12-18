<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'is_custom' => 'boolean', 'open_in_new_tab' => 'boolean'];

    /** Translations of a custom item's label; the default text is the `label` column. */
    public function labels()
    {
        return $this->hasMany(MenuItemLabel::class);
    }

    public function permission()
    {
        return $this->belongsTo(Permission::class);
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }
}
