<?php

namespace Lasabro\Framework\Console;

use Lasabro\Framework\Packages\PluginInstaller;
use Lasabro\Framework\Plugin\PluginException;
use Lasabro\Framework\Plugin\PluginManager;

class PluginRemoveCommand extends PluginRequireCommand
{
    protected $signature = 'lasabro:plugin:remove
        {plugin : Plugin id, for example Lasabro.Hr}
        {--purge : Also delete the plugin\'s tables and data (cannot be undone)}
        {--force : Do not ask for confirmation when purging}
        {--web : Also remove the plugin\'s web package and regenerate the web registry}';
    protected $description = 'Deactivate, uninstall and remove a plugin package (composer remove). Data are deleted only with --purge';

    public function handle(PluginInstaller $installer, ?PluginManager $plugins = null): int
    {
        $plugins ??= $this->laravel->make(PluginManager::class);
        try {
            $id = (string) $this->argument('plugin');
            $plugins->manifest($id);
            $purge = (bool) $this->option('purge');
            if ($purge && ! $this->option('force') && ! $this->confirm("This deletes every table and row owned by {$id}. It cannot be undone. Continue?", false)) {
                $this->line('Cancelled.');

                return self::SUCCESS;
            }

            return $this->print($installer->remove($plugins, $id, $purge, (bool) $this->option('web')));
        } catch (PluginException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
