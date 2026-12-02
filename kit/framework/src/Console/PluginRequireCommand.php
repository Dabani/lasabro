<?php

namespace Lasabro\Framework\Console;

use Lasabro\Framework\Packages\InstallReport;
use Lasabro\Framework\Packages\PackageException;
use Lasabro\Framework\Packages\PluginInstaller;

class PluginRequireCommand extends PackageCommand
{
    protected $signature = 'lasabro:plugin:require
        {package : composer package of the plugin, for example lasabro/hr or lasabro/hr:^1.0}
        {--activate : Switch the plugin (and what it requires) on after installing it}
        {--adopt : With --activate: the plugin\'s data already exist, record its seeders instead of running them}
        {--web : Also install the plugin\'s web package and regenerate the web registry}';
    protected $description = 'Install a plugin package (composer require), migrate, and optionally activate it and add its web package';

    public function handle(PluginInstaller $installer): int
    {
        try {
            $report = $installer->install((string) $this->argument('package'), (bool) $this->option('activate'), (bool) $this->option('adopt'), (bool) $this->option('web'));
        } catch (PackageException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return $this->print($report);
    }

    protected function print(InstallReport $report): int
    {
        foreach ($report->steps() as $s) {
            $this->line(($s['ok'] ? '<info>ok</info>   ' : '<error>FAIL</error> ') . $s['label']);
            if (! $s['ok'] && $s['output'] !== '') {
                $this->line($s['output']);
            }
        }

        return $report->ok() ? self::SUCCESS : self::FAILURE;
    }
}
