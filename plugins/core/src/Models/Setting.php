<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class Setting extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];
}
