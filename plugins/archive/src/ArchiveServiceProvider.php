<?php

namespace Lasabro\Archive;

use Lasabro\Archive\Reports\ArchiveReportProvider;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Reports\Services\ReportRegistry;

/**
 * Archive and records: routes, migrations, translations and commands are loaded by the base class from this plugin's folders.
 */
class ArchiveServiceProvider extends PluginServiceProvider
{
    /** Offers this plugin's reports to Lasabro.Reports when that plugin is installed; nothing happens without it. */
    protected function bootPlugin(): void
    {
        $this->callAfterResolving(ReportRegistry::class, fn (ReportRegistry $registry) => $registry->register($this->app->make(ArchiveReportProvider::class)));
    }
}
