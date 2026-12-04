<?php

namespace Lasabro\ServiceDesk;

use Lasabro\Core\Contracts\DashboardDataProvider;
use Lasabro\Core\Contracts\DeadlineCheck;
use Lasabro\Core\Support\Extensions;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Reports\Services\ReportRegistry;
use Lasabro\ServiceDesk\Dashboard\ServiceDeskDashboardData;
use Lasabro\ServiceDesk\Deadlines\ServiceDeskDeadlines;
use Lasabro\ServiceDesk\Reports\ServiceDeskReportProvider;

/**
 * Service desk and IT operations: routes, migrations, translations and commands are loaded by the base class from this plugin's folders.
 */
class ServiceDeskServiceProvider extends PluginServiceProvider
{
    /** Offers this plugin's reports to Lasabro.Reports when that plugin is installed; nothing happens without it. */
    protected function bootPlugin(): void
    {
        $this->callAfterResolving(ReportRegistry::class, fn (ReportRegistry $registry) => $registry->register($this->app->make(ServiceDeskReportProvider::class)));
        $this->callAfterResolving(Extensions::class, fn (Extensions $e) => $e->register(DashboardDataProvider::class, $this->app->make(ServiceDeskDashboardData::class)));
        $this->callAfterResolving(Extensions::class, fn (Extensions $e) => $e->register(DeadlineCheck::class, $this->app->make(ServiceDeskDeadlines::class)));
    }
}
