<?php

namespace Lasabro\Core\Support\Lasabro;

use Lasabro\Core\Support\Declared;
use Lasabro\Framework\Contracts\DeclarationHandler;
use Lasabro\Framework\Plugin\Manifest;

/**
 * Declaration type `permissions`: resources/permissions.php lists [code, group, name]. Activating the plugin creates what is missing and never changes what exists.
 * Deactivating or uninstalling leaves the data: roles and records refer to it.
 */
final class PermissionDeclarationHandler implements DeclarationHandler
{
    public function type(): string
    {
        return 'permissions';
    }

    public function sync(Manifest $plugin, array $items): array
    {
        DeclarationShape::permissions($plugin->id, $items);

        return Declared::permissions($items, false);
    }

    public function setActive(Manifest $plugin, bool $active, array $codes): void {}

    public function remove(Manifest $plugin, array $codes): void {}
}
