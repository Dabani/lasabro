<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\HasGeneratedCode;

class Department extends Model
{
    use HasGeneratedCode;

    protected static string $codeEntity = 'department';

    use BelongsToOrganization, HasUlids;

    protected $guarded = [];   // controllers only pass validated data; organization_id is set by the tenant trait

    protected $casts = ['is_active' => 'boolean'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }
}
