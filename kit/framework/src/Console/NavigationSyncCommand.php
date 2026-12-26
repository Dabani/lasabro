<?php

declare(strict_types=1);

namespace Lasabro\Framework\Console;

use Lasabro\Framework\Contracts\ResourceLedger;
use Lasabro\Framework\Plugin\DeclarationRegistry;
use Lasabro\Framework\Plugin\PluginManager;

class NavigationSyncCommand extends PluginCommand
{
    protected $signature = 'lasabro:navigation:sync';

    protected $description = 'Synchronize navigation declarations for active plugins';

    public function handle(
        PluginManager $pm,
        DeclarationRegistry $registry,
        ResourceLedger $ledger,
    ): int {
        return $this->guarded($pm, function (PluginManager $pm) use ($registry, $ledger) {
            $handler = $registry->get('navigation');

            if ($handler === null) {
                $this->error('The navigation declaration handler is not registered.');

                return self::FAILURE;
            }

            $resolver = $pm->resolver();
            $syncedPlugins = 0;
            $syncedItems = 0;

            foreach ($resolver->order(array_keys($pm->manifests())) as $id) {
                if (! $resolver->isActive($id)) {
                    continue;
                }

                $plugin = $pm->manifest($id);

                if (! in_array('navigation', $plugin->declares, true)) {
                    continue;
                }

                $file = $plugin->path . '/resources/navigation.php';

                if (! is_file($file)) {
                    throw new \RuntimeException(
                        "{$id}: resources/navigation.php is missing."
                    );
                }

                $items = require $file;

                if (! is_array($items)) {
                    throw new \RuntimeException("{$id}: navigation declaration must return an array.");
                }

                $previous = $ledger->codes($id, 'navigation');

                $codes = $handler->sync($plugin, array_values($items));

                // Remove rows that were previously declared but are no longer present.
                $stale = array_values(array_diff($previous, $codes));

                if ($stale !== []) {
                    $handler->remove($plugin, $stale);
                }

                $ledger->record($id, 'navigation', $codes);
                $handler->setActive($plugin, true, $codes);

                ++$syncedPlugins;
                $syncedItems += count($codes);
            }

            $this->info("Synchronized {$syncedItems} navigation items across {$syncedPlugins} active plugins.");

            return self::SUCCESS;
        });
    }
}
