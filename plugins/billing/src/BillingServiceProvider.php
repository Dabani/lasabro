<?php

namespace Lasabro\Billing;

use Illuminate\Console\Scheduling\Schedule;
use Lasabro\Billing\Console\InvoicesOverdue;
use Lasabro\Billing\Services\CreditNoteApprovalHandler;
use Lasabro\Billing\Services\InvoiceApprovalHandler;
use Lasabro\Framework\PluginServiceProvider;

/** Invoice / credit-note approval handlers and the overdue job. */
class BillingServiceProvider extends PluginServiceProvider
{
    protected function bootPlugin(): void
    {
        config(['cops.approval_handlers' => array_merge(config('cops.approval_handlers', []), ['invoice' => InvoiceApprovalHandler::class, 'credit_note' => CreditNoteApprovalHandler::class])]);
        $this->commands([InvoicesOverdue::class]);
        $this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('cops:invoices-overdue')->dailyAt('06:00')->withoutOverlapping());
    }
}
