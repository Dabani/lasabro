<?php

namespace Lasabro\Core\Support\Lasabro;

use Lasabro\Core\Services\Navigation\NavigationCache;
use Lasabro\Framework\Plugin\Manifest;

/** Declaration type `menu`: resources/menu.php lists the menu item codes a plugin owns. */
final class MenuVisibilityHandler extends CodeVisibilityHandler
{
    public function type(): string
    {
        return 'menu';
    }

    protected function table(): string
    {
        return 'menu_items';
    }

    /** Activation and removal update rows without model events, so cached navigation trees are expired here. */
    public function setActive(Manifest $plugin, bool $active, array $codes): void
    {
        parent::setActive($plugin, $active, $codes);
        NavigationCache::bumpGlobal();
    }
}
