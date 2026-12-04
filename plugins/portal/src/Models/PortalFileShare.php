<?php

namespace Lasabro\Portal\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Files\Models\FileAsset;

class PortalFileShare extends Model
{
    use BelongsToOrganization, HasUlids;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];

    public function file()
    {
        return $this->belongsTo(FileAsset::class, 'file_id');
    }
}
