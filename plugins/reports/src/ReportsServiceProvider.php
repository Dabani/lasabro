<?php

namespace Lasabro\Reports;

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
        $this->callAfterResolving(ReportRegistry::class, function (ReportRegistry $registry) {
            $registry->register($this->app->make(ExecutiveReportProvider::class));
            $registry->register($this->app->make(DeliveryReportProvider::class));
        });
    }
}
