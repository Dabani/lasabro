<?php

namespace Lasabro\Framework\Console;

use Lasabro\Framework\Packages\PackageManager;

class PackageAuditCommand extends PackageCommand
{
    protected $signature = 'lasabro:package:audit {manager=composer : composer or npm}';
    protected $description = 'Check the installed packages for known vulnerabilities';

    public function handle(PackageManager $packages): int
    {
        return $this->runPackageCommand(fn () => $packages->audit((string) $this->argument('manager')));
    }
}
