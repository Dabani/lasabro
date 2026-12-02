<?php

namespace Lasabro\Framework\Console;

use Lasabro\Framework\Packages\PackageManager;

class PackageRemoveCommand extends PackageCommand
{
    protected $signature = 'lasabro:package:remove {manager : composer or npm} {package : the package name, without constraint}';
    protected $description = 'Remove a package with composer or npm';

    public function handle(PackageManager $packages): int
    {
        return $this->runPackageCommand(fn () => $packages->remove((string) $this->argument('manager'), (string) $this->argument('package')));
    }
}
