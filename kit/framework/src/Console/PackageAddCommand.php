<?php

namespace Lasabro\Framework\Console;

use Lasabro\Framework\Packages\PackageManager;

class PackageAddCommand extends PackageCommand
{
    protected $signature = 'lasabro:package:add
        {manager : composer (PHP, the API) or npm (the web app)}
        {package : vendor/name[:constraint] for composer, @scope/name[@constraint] for npm}
        {--dev : Add as a development dependency}';
    protected $description = 'Add a package with composer or npm (allow-listed vendors only unless third-party packages are enabled)';

    public function handle(PackageManager $packages): int
    {
        return $this->runPackageCommand(fn () => $packages->add((string) $this->argument('manager'), (string) $this->argument('package'), (bool) $this->option('dev')));
    }
}
