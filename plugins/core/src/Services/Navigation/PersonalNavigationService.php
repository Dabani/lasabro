<?php

namespace Lasabro\Core\Services\Navigation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Support\Navigation\Limits;
use Lasabro\Core\Support\Navigation\NavigationError;

/** What one person keeps for themselves in one organization: pinned pages, recent pages and panel state. Not audited (X-04). */
class PersonalNavigationService
{
    public function __construct(private OrganizationContext $ctx, private NavigationProfileSelector $selector, private NavigationCache $cache) {}

    /** @return array<string, string> code => item id, for the links this person can see */
    private function visibleLinks(): array
    {
        $links = [];
        $stack = $this->cache->tree($this->ctx, $this->selector->forUser($this->ctx));
        while ($node = array_pop($stack)) {
            if ($node['route'] !== null || $node['external_url'] !== null) {
                $links[$node['code']] = $node['id'];
            }
            array_push($stack, ...$node['children']);
        }

        return $links;
    }

    private function mine(string $table)
    {
        return DB::table($table)->where('organization_id', $this->ctx->organizationId())->where('user_id', $this->ctx->userId());
    }

    public function setPanelCollapsed(bool $collapsed): bool
    {
        $now = now();
        DB::table('user_navigation_preferences')->upsert(
            [['id' => (string) Str::ulid(), 'organization_id' => $this->ctx->organizationId(), 'user_id' => $this->ctx->userId(), 'panel_collapsed' => $collapsed, 'created_at' => $now, 'updated_at' => $now]],
            ['user_id', 'organization_id'], ['panel_collapsed', 'updated_at'],
        );

        return $collapsed;
    }

    /**
     * Replaces the list. Rows for pages that are out of sight at the moment are replaced with the rest:
     * the client sends exactly the list it shows.
     *
     * @param  list<string>  $codes
     * @return list<string>
     */
    public function setFavorites(array $codes): array
    {
        $links = $this->visibleLinks();
        foreach ($codes as $i => $code) {
            if (! isset($links[$code])) {
                NavigationError::invalid("codes.{$i}", 'not_visible');
            }
        }
        $codes = array_values($codes);

        DB::transaction(function () use ($codes, $links) {
            $this->mine('navigation_favorites')->delete();
            $now = now();
            foreach ($codes as $position => $code) {
                DB::table('navigation_favorites')->insert([
                    'id' => (string) Str::ulid(), 'organization_id' => $this->ctx->organizationId(), 'user_id' => $this->ctx->userId(),
                    'menu_item_id' => $links[$code], 'sort_order' => $position, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }, 3);

        return $codes;
    }

    public function recordVisit(string $code): void
    {
        $links = $this->visibleLinks();
        if (! isset($links[$code])) {
            NavigationError::invalid('code', 'not_visible');
        }
        DB::table('navigation_recents')->upsert(
            [['id' => (string) Str::ulid(), 'organization_id' => $this->ctx->organizationId(), 'user_id' => $this->ctx->userId(), 'menu_item_id' => $links[$code], 'visited_at' => now()]],
            ['user_id', 'organization_id', 'menu_item_id'], ['visited_at'],
        );

        $stale = $this->mine('navigation_recents')->orderByDesc('visited_at')->orderByDesc('id')->skip(Limits::MAX_RECENTS)->take(PHP_INT_MAX)->pluck('id');
        if ($stale->isNotEmpty()) {
            DB::table('navigation_recents')->whereIn('id', $stale)->delete();
        }
    }

    public function clearRecents(): void
    {
        $this->mine('navigation_recents')->delete();
    }
}
