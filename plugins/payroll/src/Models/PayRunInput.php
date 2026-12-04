<?php

namespace Lasabro\Payroll\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Hr\Models\Employee;

class PayRunInput extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'pay_run_inputs';

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2'];

    public function component()
    {
        return $this->belongsTo(PayComponent::class, 'component_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    protected static function booted(): void
    {
        foreach (['creating', 'updating', 'deleting'] as $event) {
            static::$event(fn ($m) => PayRunLock::assertOpen($m->run_id));
        }
    }
}
