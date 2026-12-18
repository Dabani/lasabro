<?php

namespace Lasabro\Core\Support\Lasabro;

use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Support\Navigation\Limits;
use Lasabro\Core\Support\Navigation\Safe;
use Lasabro\Framework\Plugin\PluginException;

/** Checks the files a plugin declares before they are written, so a mistake is reported with the plugin and the entry, not as a PHP error. */
final class DeclarationShape
{
    /** resources/permissions.php: a list of [code, permission group, name]. */
    public static function permissions(string $plugin, array $items): void
    {
        foreach ($items as $i => $item) {
            if (! is_array($item) || count($item) !== 3 || ! array_is_list($item) || array_filter($item, 'is_string') !== $item) {
                throw new PluginException("{$plugin}: entry ".($i + 1).' of resources/permissions.php must be a list of three texts: [code, group, name].');
            }
        }
    }

    /** resources/lookups.php: a list of [type code, type name, rows], each row [code, colour, icon, en, fr, rw, sw, sort?]. */
    public static function lookups(string $plugin, array $items): void
    {
        foreach ($items as $i => $item) {
            if (! is_array($item) || count($item) !== 3 || ! is_string($item[0] ?? null) || ! is_string($item[1] ?? null) || ! is_array($item[2] ?? null)) {
                throw new PluginException("{$plugin}: entry ".($i + 1).' of resources/lookups.php must be [type code, type name, rows].');
            }
            foreach ($item[2] as $j => $row) {
                if (! is_array($row) || ! array_is_list($row) || count($row) < 7 || count($row) > 8 || ! is_string($row[0])) {
                    throw new PluginException("{$plugin}: row ".($j + 1)." of lookup type \"{$item[0]}\" must be [code, colour, icon, en, fr, rw, sw] with an optional sort number.");
                }
            }
        }
    }

    /**
     * resources/navigation.php: a list of [code, parent code|null, icon, route|null, permission|null, sort, description key?].
     * Also checks, against the database, that permissions and parents exist and that the resulting global tree is valid.
     */
    public static function navigation(string $plugin, array $items): void
    {
        $fail = fn (int $i, string $why) => throw new PluginException("{$plugin}: entry ".($i + 1)." of resources/navigation.php {$why}.");

        $codes = [];
        foreach ($items as $i => $item) {
            if (! is_array($item) || ! array_is_list($item) || count($item) < 6 || count($item) > 7) {
                $fail($i, 'must be a list: [code, parent code, icon, route, permission, sort order] with an optional description key');
            }
            [$code, $parent, $icon, $route, $permission, $sort] = $item;
            $description = $item[6] ?? null;
            if (! is_string($code) || ! Safe::code($code)) {
                $fail($i, 'has an invalid code');
            }
            if (isset($codes[$code])) {
                $fail($i, "repeats the code {$code}");
            }
            if ($parent !== null && ! is_string($parent)) {
                $fail($i, 'has a parent that is neither a code nor null');
            }
            if (! is_string($icon) || ! Safe::icon($icon)) {
                $fail($i, 'has an invalid icon name');
            }
            if ($route !== null && (! is_string($route) || ! Safe::route($route))) {
                $fail($i, 'has an invalid route');
            }
            if ($permission !== null && ! is_string($permission)) {
                $fail($i, 'has a permission that is neither a code nor null');
            }
            if (! is_int($sort) || $sort < 0 || $sort > Limits::SORT_MAX) {
                $fail($i, 'needs a sort order from 0 to '.Limits::SORT_MAX);
            }
            if ($description !== null && (! is_string($description) || mb_strlen($description) > 160)) {
                $fail($i, 'has a description key that is not a text of at most 160 characters');
            }
            $codes[$code] = $i;
        }

        $wanted = array_values(array_unique(array_filter(array_column($items, 4))));
        $unknown = array_flip(array_diff($wanted, Permission::whereIn('code', $wanted)->pluck('code')->all()));

        // The global tree as it will be once these rows are written: code => [parent code, is a link].
        $rows = MenuItem::whereNull('organization_id')->get(['id', 'code', 'parent_id', 'route', 'external_url']);
        $codeOf = $rows->pluck('code', 'id');
        $tree = [];
        foreach ($rows as $r) {
            $tree[$r->code] = [$r->parent_id === null ? null : $codeOf[$r->parent_id] ?? null, (bool) ($r->route || $r->external_url)];
        }
        foreach ($items as $i => $item) {
            if ($item[4] !== null && isset($unknown[$item[4]])) {
                $fail($i, "names the unknown permission {$item[4]}");
            }
            $tree[$item[0]] = [$item[1], $item[3] !== null];
        }
        foreach ($items as $i => $item) {
            if ($item[1] !== null && ! isset($tree[$item[1]])) {
                $fail($i, "names the unknown parent {$item[1]}");
            }
        }

        foreach ($tree as $code => [$parent]) {
            $seen = [$code => true];
            for ($node = $parent; $node !== null; $node = $tree[$node][0]) {
                $why = match (true) {
                    isset($seen[$node]) => "puts {$code} in a loop of parents",
                    $tree[$node][1] => "puts {$code} under the link {$node}",
                    count($seen) >= Limits::MAX_DEPTH => "puts {$code} below level ".Limits::MAX_DEPTH,
                    default => null,
                };
                if ($why !== null) {
                    // Blame the entry that touches this branch; without one, the problem was already in the database.
                    $culprit = $codes[$code] ?? $codes[$node] ?? null;
                    foreach (array_keys($seen) as $c) {
                        $culprit ??= $codes[$c] ?? null;
                    }
                    if ($culprit !== null) {
                        $fail($culprit, $why);
                    }
                    break;
                }
                $seen[$node] = true;
            }
        }
    }
}
