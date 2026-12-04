<?php

namespace Lasabro\Hr\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class HrSetting extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_settings';

    protected $guarded = [];

    protected $casts = [];
}
