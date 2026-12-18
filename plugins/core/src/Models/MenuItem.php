<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Services\Navigation\NavigationCache;

class MenuItem extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'is_custom' => 'boolean', 'open_in_new_tab' => 'boolean'];

    /** Translations of a custom item's label; the default text is the `label` column. */
    /** Any change to a menu row makes cached navigation trees stale. */
    protected static function booted(): void
    {
        $bump = fn (self $item) => $item->organization_id === null
            ? NavigationCache::bumpGlobal()
            : NavigationCache::bumpOrganization($item->organization_id);
        static::saved($bump);
        static::deleted($bump);
    }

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
