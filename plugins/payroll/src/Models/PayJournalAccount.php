<?php

namespace Lasabro\Payroll\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Lasabro\Core\Support\BelongsToOrganization;

class PayJournalAccount extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'pay_journal_accounts';

    protected $guarded = [];
}
