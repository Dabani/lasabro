<?php

namespace Lasabro\Portal\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Clients\Models\ClientIdentity;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class ProjectComment extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['is_client_visible' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function clientIdentity()
    {
        return $this->belongsTo(ClientIdentity::class);
    }
}
