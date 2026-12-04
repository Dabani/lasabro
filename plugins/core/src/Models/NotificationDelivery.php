<?php

namespace Lasabro\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class NotificationDelivery extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'notification_deliveries';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['sent_at' => 'datetime', 'created_at' => 'datetime'];

    public function channel()
    {
        return $this->belongsTo(LookupValue::class, 'channel_id');
    }

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }
}
