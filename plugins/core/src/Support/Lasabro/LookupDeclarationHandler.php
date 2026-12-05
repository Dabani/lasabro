<?php

namespace Lasabro\Core\Support\Lasabro;

use Lasabro\Core\Support\Declared;
use Lasabro\Framework\Contracts\DeclarationHandler;
use Lasabro\Framework\Plugin\Manifest;

/**
 * Declaration type `lookups`: resources/lookups.php lists [type code, type name, rows]. Activating the plugin creates what is missing and never changes what exists.
 * Deactivating or uninstalling leaves the data: roles and records refer to it.
 */
final class LookupDeclarationHandler implements DeclarationHandler
{
    public function type(): string
    {
        return 'lookups';
    }

    public function sync(Manifest $plugin, array $items): array
    {
        DeclarationShape::lookups($plugin->id, $items);

        return Declared::lookups($items, false);
    }

    public function setActive(Manifest $plugin, bool $active, array $codes): void {}

    public function remove(Manifest $plugin, array $codes): void {}
}
