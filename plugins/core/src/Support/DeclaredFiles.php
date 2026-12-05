<?php

namespace Lasabro\Core\Support;

use Lasabro\Framework\Plugin\PluginManager;

/** Reads one declaration file (resources/<type>.php) from every installed plugin, the core first. */
final class DeclaredFiles
{
    /** @return array<int, array> the items of every plugin, concatenated */
    public static function all(string $type): array
    {
        $manifests = array_values(app(PluginManager::class)->manifests());
        usort($manifests, fn ($a, $b) => [$a->id !== 'Lasabro.Core', $a->id] <=> [$b->id !== 'Lasabro.Core', $b->id]);
        $items = [];
        foreach ($manifests as $manifest) {
            $file = $manifest->path.'/resources/'.$type.'.php';
            if (is_file($file)) {
                $items = array_merge($items, array_values((array) require $file));
            }
        }

        return $items;
    }
}
