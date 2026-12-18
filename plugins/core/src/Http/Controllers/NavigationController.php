<?php

namespace Lasabro\Core\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Lasabro\Core\Services\Navigation\NavigationCache;
use Lasabro\Core\Services\Navigation\NavigationProfileSelector;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Support\Navigation\Limits;

class NavigationController extends Controller
{
    /** The signed-in person's navigation: resolved tree, profile, favorites, recent pages and preferences. */
    public function show(OrganizationContext $ctx, NavigationProfileSelector $selector, NavigationCache $cache)
    {
        $profile = $selector->select($ctx);
        $items = $cache->tree($ctx, $profile['profile_id']);

        $links = [];
        $stack = $items;
        while ($node = array_pop($stack)) {
            if ($node['route'] !== null || $node['external_url'] !== null) {
                $links[$node['id']] = $node['code'];
            }
            array_push($stack, ...$node['children']);
        }

        $mine = fn (string $table) => DB::table($table)
            ->where('organization_id', $ctx->organizationId())->where('user_id', $ctx->userId());
        // One query for both lists: favorites carry their position, recent pages their time.
        $rows = $mine('navigation_favorites')->selectRaw("'f' as kind, menu_item_id, sort_order as position, null as visited_at")
            ->unionAll($mine('navigation_recents')->selectRaw("'r', menu_item_id, 0, visited_at"))
            ->get();
        $codes = fn ($list) => $list->map(fn ($r) => $links[$r->menu_item_id] ?? null)->filter()->values();

        return response()->json(['data' => [
            'version' => NavigationCache::version($items),
            'profile' => ['id' => $profile['profile_id'] ?? 'system', 'code' => $profile['code'], 'name' => $profile['name'], 'source' => $profile['source']],
            'items' => $items,
            'favorites' => $codes($rows->where('kind', 'f')->sortBy([['position', 'asc'], ['menu_item_id', 'asc']])),
            'recents' => $codes($rows->where('kind', 'r')->sortByDesc('visited_at'))->take(Limits::RECENTS_RETURNED),
            'preferences' => ['panel_collapsed' => (bool) $mine('user_navigation_preferences')->value('panel_collapsed')],
        ]]);
    }
}
