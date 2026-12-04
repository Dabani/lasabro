<?php

namespace Lasabro\Compliance\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class BackupVerification extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'backup_verifications';

    protected $guarded = [];

    protected $casts = ['backup_date' => 'date', 'verified_at' => 'datetime'];

    public function location()
    {
        return $this->belongsTo(LookupValue::class, 'location_id');
    }

    public function result()
    {
        return $this->belongsTo(LookupValue::class, 'result_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
