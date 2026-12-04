<?php

namespace Lasabro\Clients\Models;

use App\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Clients\Support\BelongsToClient;

class ClientContact extends Model
{
    use BelongsToClient, BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['is_primary' => 'boolean'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
