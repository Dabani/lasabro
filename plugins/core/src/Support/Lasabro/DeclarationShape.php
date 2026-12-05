<?php

namespace Lasabro\Core\Support\Lasabro;

use Lasabro\Framework\Plugin\PluginException;

/** Checks the files a plugin declares before they are written, so a mistake is reported with the plugin and the entry, not as a PHP error. */
final class DeclarationShape
{
    /** resources/permissions.php: a list of [code, permission group, name]. */
    public static function permissions(string $plugin, array $items): void
    {
        foreach ($items as $i => $item) {
            if (! is_array($item) || count($item) !== 3 || ! array_is_list($item) || array_filter($item, 'is_string') !== $item) {
                throw new PluginException("{$plugin}: entry ".($i + 1)." of resources/permissions.php must be a list of three texts: [code, group, name].");
            }
        }
    }

    /** resources/lookups.php: a list of [type code, type name, rows], each row [code, colour, icon, en, fr, rw, sw, sort?]. */
    public static function lookups(string $plugin, array $items): void
    {
        foreach ($items as $i => $item) {
            if (! is_array($item) || count($item) !== 3 || ! is_string($item[0] ?? null) || ! is_string($item[1] ?? null) || ! is_array($item[2] ?? null)) {
                throw new PluginException("{$plugin}: entry ".($i + 1)." of resources/lookups.php must be [type code, type name, rows].");
            }
            foreach ($item[2] as $j => $row) {
                if (! is_array($row) || ! array_is_list($row) || count($row) < 7 || count($row) > 8 || ! is_string($row[0])) {
                    throw new PluginException("{$plugin}: row ".($j + 1)." of lookup type \"{$item[0]}\" must be [code, colour, icon, en, fr, rw, sw] with an optional sort number.");
                }
            }
        }
    }
}
