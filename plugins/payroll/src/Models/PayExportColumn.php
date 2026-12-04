<?php

namespace Lasabro\Payroll\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class PayExportColumn extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'pay_export_columns';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['truncate' => 'boolean', 'decimals' => 'integer', 'width' => 'integer', 'position' => 'integer'];

    public function scheme()
    {
        return $this->belongsTo(PayScheme::class, 'scheme_id');
    }

    public function component()
    {
        return $this->belongsTo(PayComponent::class, 'component_id');
    }
}
