<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class AppNotification extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'app_notifications';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['read_at' => 'datetime', 'created_at' => 'datetime'];
}
