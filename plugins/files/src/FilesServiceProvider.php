<?php

namespace Lasabro\Files;

use Lasabro\Core\Contracts\DashboardDataProvider;
use Lasabro\Core\Contracts\SingleFileStore;
use Lasabro\Core\Support\Extensions;
use Lasabro\Files\Console\PurgeDeletedFiles;
use Lasabro\Files\Dashboard\FilesDashboardData;
use Lasabro\Files\Services\ClamAvScanner;
use Lasabro\Files\Services\FileScanner;
use Lasabro\Files\Services\FileServiceSingleStore;
use Lasabro\Files\Services\NullFileScanner;
use Lasabro\Framework\PluginServiceProvider;

/**
 * Binds the malware scanner (ClamAV when OPS_CLAMAV is enabled, a permissive scanner otherwise) and the single-file store used for avatars and logos, answers the file widgets and registers the purge command.
 */
class FilesServiceProvider extends PluginServiceProvider
{
    protected array $commands = [PurgeDeletedFiles::class];

    protected function registerPlugin(): void
    {
        $this->app->bind(FileScanner::class, config('ops.clamav.enabled') ? ClamAvScanner::class : NullFileScanner::class);
        $this->app->bind(SingleFileStore::class, FileServiceSingleStore::class);
    }

    protected function bootPlugin(): void
    {
        $this->callAfterResolving(Extensions::class, fn (Extensions $e) => $e->register(DashboardDataProvider::class, $this->app->make(FilesDashboardData::class)));
    }
}
