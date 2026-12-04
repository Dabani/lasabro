<?php

namespace Lasabro\Compliance;

use Lasabro\Compliance\Dashboard\ComplianceDashboardData;
use Lasabro\Compliance\Deadlines\ComplianceDeadlines;
use Lasabro\Compliance\Health\BackupHealthContributor;
use Lasabro\Compliance\Reports\ComplianceReportProvider;
use Lasabro\Core\Contracts\DashboardDataProvider;
use Lasabro\Core\Contracts\DeadlineCheck;
use Lasabro\Core\Contracts\HealthContributor;
use Lasabro\Core\Support\Extensions;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Reports\Services\ReportRegistry;

/**
 * Compliance: routes, migrations, translations and commands are loaded by the base class from this plugin's folders.
 */
class ComplianceServiceProvider extends PluginServiceProvider
{
    /** Offers this plugin's reports to Lasabro.Reports when that plugin is installed; nothing happens without it. */
    protected function bootPlugin(): void
    {
        $this->callAfterResolving(ReportRegistry::class, fn (ReportRegistry $registry) => $registry->register($this->app->make(ComplianceReportProvider::class)));
        $this->callAfterResolving(Extensions::class, fn (Extensions $e) => $e->register(DashboardDataProvider::class, $this->app->make(ComplianceDashboardData::class)));
        $this->callAfterResolving(Extensions::class, fn (Extensions $e) => $e->register(DeadlineCheck::class, $this->app->make(ComplianceDeadlines::class)));
        $this->callAfterResolving(Extensions::class, fn (Extensions $e) => $e->register(HealthContributor::class, $this->app->make(BackupHealthContributor::class)));
    }
}
