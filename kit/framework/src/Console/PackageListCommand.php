<?php

namespace Lasabro\Framework\Console;

use Lasabro\Framework\Packages\PackageManager;

class PackageListCommand extends PackageCommand
{
    protected $signature = 'lasabro:package:list {manager=composer : composer or npm}';
    protected $description = 'List the direct dependencies of the API (composer) or the web app (npm)';

    public function handle(PackageManager $packages): int
    {
        return $this->runPackageCommand(fn () => $packages->list((string) $this->argument('manager')));
    }
}
