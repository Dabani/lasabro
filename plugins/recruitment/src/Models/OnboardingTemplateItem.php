<?php

namespace Lasabro\Recruitment\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class OnboardingTemplateItem extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'hr_onboarding_template_items';

    protected $guarded = [];

    protected $casts = ['offset_days' => 'integer', 'is_active' => 'boolean'];
}
