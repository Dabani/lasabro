<?php

namespace Lasabro\Payroll\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Casts\UtcDateTime;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\Immutable;

class PayExport extends Model
{
    use BelongsToOrganization, HasUlids, Immutable;

    protected $table = 'pay_exports';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['content'];

    protected $casts = ['content' => 'encrypted', 'total_amount' => 'decimal:2', 'row_count' => 'integer', 'created_at' => UtcDateTime::class];

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->created_at ??= now());
    }

    public function run()
    {
        return $this->belongsTo(PayRun::class, 'run_id');
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
