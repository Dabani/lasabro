<?php

namespace Lasabro\Files;

use Lasabro\Files\Console\PurgeDeletedFiles;
use Lasabro\Files\Services\ClamAvScanner;
use Lasabro\Files\Services\FileScanner;
use Lasabro\Files\Services\NullFileScanner;
use Lasabro\Framework\PluginServiceProvider;

/**
 * Binds the malware scanner (ClamAV when OPS_CLAMAV is enabled, a permissive scanner otherwise) and registers the purge command.
 */
class FilesServiceProvider extends PluginServiceProvider
{
    protected array $commands = [PurgeDeletedFiles::class];

    protected function registerPlugin(): void
    {
        $this->app->bind(FileScanner::class, config('ops.clamav.enabled') ? ClamAvScanner::class : NullFileScanner::class);
    }
}
