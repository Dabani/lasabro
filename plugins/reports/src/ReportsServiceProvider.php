<?php

namespace Lasabro\Reports;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Reports\Services\DeliveryReportProvider;
use Lasabro\Reports\Services\ExecutiveReportProvider;
use Lasabro\Reports\Services\ReportRegistry;

/**
 * Holds the registry of report providers and registers the executive overview and the delivery report.
 */
class ReportsServiceProvider extends PluginServiceProvider
{
    protected function registerPlugin(): void
    {
        $this->app->singleton(ReportRegistry::class);
    }

    protected function bootPlugin(): void
    {
        $by = fn (Request $r) => $r->user()?->getAuthIdentifier() ?: $r->ip();
        RateLimiter::for('reports', fn (Request $r) => Limit::perMinute(30)->by($by($r)));
        RateLimiter::for('report-export', fn (Request $r) => Limit::perMinute(6)->by($by($r)));
        $this->callAfterResolving(ReportRegistry::class, function (ReportRegistry $registry) {
            $registry->register($this->app->make(ExecutiveReportProvider::class));
            $registry->register($this->app->make(DeliveryReportProvider::class));
        });
    }
}
