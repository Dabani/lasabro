<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\HasGeneratedCode;

class Location extends Model
{
    use HasGeneratedCode;

    protected static string $codeEntity = 'location';

    use BelongsToOrganization, HasUlids;

    protected $guarded = [];   // controllers only pass validated data; organization_id is set by the tenant trait

    protected $casts = ['is_active' => 'boolean'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function type()
    {
        return $this->belongsTo(LookupValue::class, 'location_type_id');
    }
}
