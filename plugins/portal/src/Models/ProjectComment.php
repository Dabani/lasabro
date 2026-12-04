<?php

namespace Lasabro\Portal\Models;

use App\Models\User;
use App\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Clients\Models\ClientIdentity;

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
