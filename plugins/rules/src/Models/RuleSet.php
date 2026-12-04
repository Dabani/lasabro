<?php

namespace Lasabro\Rules\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Models\LookupValue;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\BelongsToOrganization;
use Lasabro\Core\Support\HasGeneratedCode;

class RuleSet extends Model
{
    use HasGeneratedCode;

    protected static string $codeEntity = 'rule_set';

    use BelongsToOrganization, HasUlids;

    protected $guarded = [];

    protected $casts = ['is_legal_profile' => 'boolean', 'requires_full_coverage' => 'boolean'];

    public function domain()
    {
        return $this->belongsTo(LookupValue::class, 'domain_id');
    }

    public function versions()
    {
        return $this->hasMany(RuleVersion::class)->orderByDesc('version');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }
}
