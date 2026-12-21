<?php

namespace Lasabro\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Framework\Plugin\DeclarationRegistry;
use Lasabro\Framework\Plugin\PluginException;
use Lasabro\Framework\Plugin\PluginManager;

/**
 * Writes the menu rows that the installed plugins declare in resources/navigation.php, plugin by plugin in dependency order.
 *
 * Plugin activation does the same through the `navigation` handler and also records what it wrote. This seeder is for a database
 * that is seeded with `db:seed` before any plugin is activated, so that it holds the same menu as one that went through activation.
 * Run it after every seeder that creates a permission a row refers to; running it again changes nothing.
 */
class NavigationDeclarationSeeder extends Seeder
{
    public function run(): void
    {
        $plugins = app(PluginManager::class);
        $handler = app(DeclarationRegistry::class)->get('navigation')
            ?? throw new PluginException('The "navigation" declaration type has no handler: is Lasabro.Core registered?');

        foreach ($plugins->resolver()->order(array_keys($plugins->manifests())) as $id) {
            if ($this->only() !== null && ! in_array($id, $this->only(), true)) {
                continue;
            }
            $plugin = $plugins->manifest($id);
            $file = $plugin->path.'/resources/navigation.php';
            if (! in_array('navigation', $plugin->declares, true) || ! is_file($file)) {
                continue;
            }
            $items = require $file;
            $handler->sync($plugin, is_array($items) ? array_values($items) : []);
        }
    }

    /** The plugins to write, or null for all of them. */
    protected function only(): ?array
    {
        return null;
    }
}
