<?php

namespace Lasabro\Compliance\Models;

use App\Models\LookupValue;
use App\Models\User;
use App\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ManagementReport extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'management_reports';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['submitted_at' => 'datetime'];

    public function kind()
    {
        return $this->belongsTo(LookupValue::class, 'kind_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
