<?php

namespace Lasabro\Procurement\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class SupplierBankAccount extends Model
{
    use HasUlids, BelongsToOrganization;

    protected $guarded = [];
    protected $hidden = ['account_number'];
    protected $casts = ['account_number' => 'encrypted', 'verified_at' => UtcDateTime::class];

    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function status() { return $this->belongsTo(LookupValue::class, 'status_id'); }
    public function proposer() { return $this->belongsTo(User::class, 'proposed_by'); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }
}
