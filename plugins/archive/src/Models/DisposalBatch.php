<?php

namespace Lasabro\Archive\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;

class DisposalBatch extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'disposal_batches';

    protected $guarded = [];

    protected $casts = ['decided_at' => 'datetime', 'executed_at' => 'datetime'];

    public function status()
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function proposer()
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function executor()
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function records()
    {
        return $this->belongsToMany(ArchiveRecord::class, 'disposal_batch_items', 'batch_id', 'record_id')->withoutGlobalScopes();
    }
}
