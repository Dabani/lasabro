<?php

namespace Lasabro\Core\Services\Navigation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Lasabro\Core\Support\Navigation\Limits;

/**
 * The one place a navigation tree is built (runtime, legacy /menu and the Studio preview): catalog, then profile
 * layers, structural safety, visibility, ordering and pruning.
 */
class NavigationResolver
{
    public function __construct(private NavigationCatalog $catalog) {}

    /**
     * @param  list<string>  $permissionCodes  the user's, or the previewed role's
     * @param  ?callable(string): bool  $canCheck  replaces the lookup in $permissionCodes when given
     * @return list<array<string, mixed>>
     */
    public function resolve(string $organizationId, ?string $profileId, array $permissionCodes, ?callable $canCheck = null): array
    {
        $items = $this->effectiveItems($organizationId, $profileId);

        $can = $canCheck ?? fn (string $code): bool => in_array($code, $permissionCodes, true);
        $children = [];
        foreach ($items as $item) {
            $children[$item['parent'] ?? ''][] = $item;
        }
        foreach ($children as &$siblings) {
            usort($siblings, fn (array $a, array $b) => [$a['sort'], $a['created_at'], $a['id']] <=> [$b['sort'], $b['created_at'], $b['id']]);
        }
        unset($siblings);

        return $this->build($children, '', $can, 1);
    }

    /**
     * Every active item with the values it has under the profile, before permissions and pruning.
     * With $discard false the profile's moves are applied as saved, so a caller can find the unsafe ones.
     *
     * @return array<string, array<string, mixed>> keyed by item id
     */
    public function effectiveItems(string $organizationId, ?string $profileId, bool $discard = true): array
    {
        $items = $this->catalog->items($organizationId);

        return $profileId === null ? $items : $this->applyLayers($items, $organizationId, $profileId, $discard);
    }

    /** @return list<string> ids of the given items whose parent, as set in $items, breaks the structure rules */
    public function unsafeMoves(array $items, array $ids): array
    {
        return array_values(array_filter($ids, fn (string $id) => ! $this->moveIsSafe($items, $id)));
    }

    private function build(array $children, string $parent, callable $can, int $depth): array
    {
        if ($depth > Limits::MAX_DEPTH) {
            return [];
        }
        $out = [];
        foreach ($children[$parent] ?? [] as $i) {
            if (($i['hidden'] ?? false) || ($i['permission'] !== null && ! $can($i['permission']))) {
                continue;   // the whole subtree goes with it
            }
            $sub = $this->build($children, $i['id'], $can, $depth + 1);
            if ($sub === [] && $this->isGroup($i)) {
                continue;
            }
            $labels = $i['labels'];
            ksort($labels);
            // Key order is part of the version hash.
            $out[] = [
                'id' => $i['id'], 'code' => $i['code'], 'label_key' => $i['label_key'], 'label' => $i['label'],
                'labels' => $labels ?: null, 'icon' => $i['icon'], 'route' => $i['route'], 'external_url' => $i['external_url'],
                'open_in_new_tab' => $i['open_in_new_tab'], 'description_key' => $i['description_key'],
                'is_custom' => $i['is_custom'], 'children' => $sub,
            ];
        }

        return $out;
    }

    private function isGroup(array $item): bool
    {
        return $item['route'] === null && $item['external_url'] === null;
    }

    /** Applies the base profile (if any) and then the profile. A profile of another organization is never loaded. */
    private function applyLayers(array $items, string $organizationId, string $profileId, bool $discard = true): array
    {
        $profiles = DB::table('navigation_profiles')->where('organization_id', $organizationId)
            ->where(fn ($q) => $q->where('id', $profileId)->orWhereIn('id', fn ($s) => $s->select('base_profile_id')
                ->from('navigation_profiles')->where('id', $profileId)->where('organization_id', $organizationId)))
            ->get(['id', 'base_profile_id'])->keyBy('id');
        if (! isset($profiles[$profileId])) {
            return $items;
        }
        $base = $profiles[$profileId]->base_profile_id;
        $layers = $base !== null && isset($profiles[$base]) ? [$base, $profileId] : [$profileId];

        $overrides = [];
        foreach (DB::table('navigation_profile_items')->whereIn('profile_id', $layers)->get() as $o) {
            $overrides[$o->profile_id][$o->menu_item_id] = $o;
        }
        $labels = [];
        foreach (DB::table('navigation_profile_item_labels as l')
            ->join('navigation_profile_items as i', 'i.id', '=', 'l.profile_item_id')
            ->join('languages', 'languages.id', '=', 'l.language_id')
            ->whereIn('i.profile_id', $layers)->get(['l.profile_item_id', 'languages.code', 'l.label']) as $l) {
            $labels[$l->profile_item_id][$l->code] = $l->label;
        }

        $rowParent = array_map(fn (array $i) => $i['parent'], $items);
        foreach ($layers as $layer) {
            foreach ($overrides[$layer] ?? [] as $id => $o) {
                if (! isset($items[$id])) {
                    continue;
                }
                $items[$id]['hidden'] = (bool) $o->is_hidden;
                if ($o->reparent) {
                    $items[$id]['parent'] = $o->parent_menu_item_id;
                }
                if ($o->sort_order !== null) {
                    $items[$id]['sort'] = (int) $o->sort_order;
                }
                if ($o->icon !== null) {
                    $items[$id]['icon'] = $o->icon;
                }
                $items[$id]['labels'] = array_merge($items[$id]['labels'], $labels[$o->id] ?? []);
            }
        }

        return $discard ? $this->discardUnsafeMoves($items, $rowParent, $profileId) : $items;
    }

    /** Puts an item back under its own parent when the override would break the structure. */
    private function discardUnsafeMoves(array $items, array $rowParent, string $profileId): array
    {
        $moved = [];
        foreach ($items as $id => $item) {
            if ($item['parent'] !== $rowParent[$id]) {
                $moved[$item['code']] = $id;
            }
        }
        ksort($moved, SORT_STRING);

        do {
            $changed = false;
            foreach ($moved as $code => $id) {
                if ($this->moveIsSafe($items, $id)) {
                    continue;
                }
                $items[$id]['parent'] = $rowParent[$id];
                unset($moved[$code]);
                $changed = true;
                Log::warning('navigation.override_ignored', ['item' => $code, 'profile' => $profileId]);
            }
        } while ($changed);

        return $items;
    }

    private function moveIsSafe(array $items, string $id): bool
    {
        $parent = $items[$id]['parent'];
        if ($parent !== null && (! isset($items[$parent]) || ! $this->isGroup($items[$parent]))) {
            return false;
        }
        $depth = 1;
        $seen = [];
        for ($node = $parent; $node !== null && isset($items[$node]); $node = $items[$node]['parent']) {
            if ($node === $id) {
                return false;   // cycle through this item
            }
            if (isset($seen[$node])) {
                return true;    // a cycle further up: the item that closes it is discarded, then this one is rechecked
            }
            $seen[$node] = true;
            $depth++;
        }

        return $this->subtreeFits($items, $id, $depth);
    }

    /** Nothing may sit below level MAX_DEPTH, and a group may not sit on it. */
    private function subtreeFits(array $items, string $id, int $depth): bool
    {
        if ($depth > Limits::MAX_DEPTH) {
            return false;
        }
        if ($depth === Limits::MAX_DEPTH && $this->isGroup($items[$id])) {
            return false;   // level 3 holds links only
        }
        foreach ($items as $childId => $child) {
            if ($child['parent'] === $id) {
                if (! $this->subtreeFits($items, $childId, $depth + 1)) {
                    return false;
                }
            }
        }

        return true;
    }
}
