<?php

namespace Lasabro\Files\Models;

use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;

class FileLink extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function type()
    {
        return $this->belongsTo(LookupValue::class, 'link_type_id');
    }
}
