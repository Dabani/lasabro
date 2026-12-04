<?php

namespace Lasabro\Hr\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\Department;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\HasGeneratedCode;

class HrPosition extends Model
{
    use HasGeneratedCode;

    protected static string $codeEntity = 'hr_position';

    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_positions';

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function grade()
    {
        return $this->belongsTo(HrGrade::class, 'grade_id');
    }
}
