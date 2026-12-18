<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Lasabro\Core\Http\Controllers\NavigationController;
use Lasabro\Core\Models\Language;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\NavigationProfile;
use Lasabro\Core\Models\NavigationProfileItem;
use Lasabro\Core\Models\NavigationProfileItemLabel;
use Lasabro\Core\Models\NavigationProfileRole;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Models\User;
use Lasabro\Core\Services\Navigation\NavigationCache;
use Lasabro\Core\Services\Navigation\NavigationProfileSelector;
use Lasabro\Core\Services\Navigation\NavigationResolver;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Services\SettingsService;
use Tests\TestCase;

/** T-09 to T-14: resolution, structural safety, profile selection, caching, version and visibility. */
class NavigationResolverTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    /** @var array<string, MenuItem> */
    private array $items = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
    }

    /** A small catalog of its own, so whole trees can be compared. The seeded rows are switched off. */
    private function catalog(): void
    {
        MenuItem::query()->update(['is_active' => false]);
        foreach ([
            // code, parent, route, sort
            ['a', null, null, 1], ['a.one', 'a', '/one', 1], ['a.two', 'a', '/two', 2], ['a.sub', 'a', null, 3], ['a.sub.x', 'a.sub', '/x', 1],
            ['b', null, null, 2], ['b.one', 'b', '/b-one', 1], ['c', null, '/c', 3],
        ] as [$code, $parent, $route, $sort]) {
            $this->items[$code] = MenuItem::create([
                'code' => "t.$code", 'label_key' => "menu.t.$code", 'icon' => 'IconStar', 'route' => $route,
                'parent_id' => $parent ? $this->items[$parent]->id : null, 'sort_order' => $sort, 'is_active' => true,
            ]);
        }
    }

    private function profile(string $code, ?NavigationProfile $base = null): NavigationProfile
    {
        return NavigationProfile::create(['organization_id' => $this->org->id, 'code' => $code, 'name' => ucfirst($code), 'base_profile_id' => $base?->id]);
    }

    private function override(NavigationProfile $profile, string $item, array $attributes = [], array $labels = []): void
    {
        if (isset($attributes['parent'])) {
            $attributes['reparent'] = true;
            $attributes['parent_menu_item_id'] = $attributes['parent'] === 'root' ? null : $this->items[$attributes['parent']]->id;
            unset($attributes['parent']);
        }
        $row = NavigationProfileItem::create($attributes + ['profile_id' => $profile->id, 'menu_item_id' => $this->items[$item]->id]);
        foreach ($labels as $language => $label) {
            NavigationProfileItemLabel::create(['profile_item_id' => $row->id, 'language_id' => Language::where('code', $language)->value('id'), 'label' => $label]);
        }
    }

    /** code => children, without the `t.` prefix. */
    private function shape(array $nodes): array
    {
        $out = [];
        foreach ($nodes as $n) {
            $out[substr($n['code'], 2)] = $this->shape($n['children']);
        }

        return $out;
    }

    private function resolve(?NavigationProfile $profile, array $permissions = []): array
    {
        return app(NavigationResolver::class)->resolve($this->org->id, $profile?->id, $permissions);
    }

    private const SYSTEM = ['a' => ['a.one' => [], 'a.two' => [], 'a.sub' => ['a.sub.x' => []]], 'b' => ['b.one' => []], 'c' => []];

    public function test_layers_apply_hidden_move_sort_icon_and_labels(): void
    {
        $this->catalog();
        $this->assertSame(self::SYSTEM, $this->shape($this->resolve(null)));

        $base = $this->profile('base');
        $this->override($base, 'a.one', ['sort_order' => 9, 'icon' => 'IconHome'], ['en' => 'One', 'fr' => 'Un']);
        $this->override($base, 'c', ['is_hidden' => true]);
        $top = $this->profile('top', $base);
        $this->override($top, 'b.one', ['parent' => 'a', 'sort_order' => 0]);
        $this->override($top, 'a.one', [], ['fr' => 'Premier']);

        $tree = $this->resolve($top);
        // b is left without children and pruned; c is hidden by the base layer.
        $this->assertSame(['a' => ['b.one' => [], 'a.two' => [], 'a.sub' => ['a.sub.x' => []], 'a.one' => []]], $this->shape($tree));
        $one = $tree[0]['children'][3];
        $this->assertSame('IconHome', $one['icon']);
        $this->assertSame(['en' => 'One', 'fr' => 'Premier'], $one['labels']);
        $this->assertNull($one['label']);
    }

    public function test_unsafe_moves_are_discarded_and_logged(): void
    {
        $this->catalog();
        $cases = [
            'under a link' => [['b.one' => 'c']],
            'a cycle' => [['a' => 'a.sub']],
            'a group on level 3' => [['b' => 'a.sub']],
            'a subtree below level 3' => [['a' => 'b']],
        ];
        $logged = [];
        Log::listen(function ($message) use (&$logged) {
            $logged[] = [$message->level, $message->message, $message->context];
        });
        foreach ($cases as $name => [$moves]) {
            $profile = $this->profile('p'.md5($name));
            foreach ($moves as $item => $parent) {
                $this->override($profile, $item, ['parent' => $parent]);
            }
            $logged = [];
            $this->assertSame(self::SYSTEM, $this->shape($this->resolve($profile)), $name);
            $this->assertSame([['warning', 'navigation.override_ignored', ['item' => 't.'.array_key_first($moves), 'profile' => $profile->id]]], $logged, $name);
        }
    }

    public function test_profile_selection_follows_level_then_code_then_the_default(): void
    {
        $context = app(OrganizationContext::class);
        $context->resolveForOrganization($this->org);
        $user = $this->makeUser('staff');
        $role = fn (string $code, int $level) => Role::create(['code' => $code, 'name' => $code, 'level' => $level]);
        [$manager, $alpha, $beta] = [$role('t_manager', 60), $role('t_alpha', 50), $role('t_beta', 50)];
        $staff = Role::where('code', 'staff')->firstOrFail();
        [$p1, $p2, $pd] = [$this->profile('p1'), $this->profile('p2'), $this->profile('pd')];
        $membership = $user->memberships()->firstOrFail();
        $selected = function (array $roles) use ($context, $membership, $user): array {
            $membership->roles()->sync(array_map(fn (Role $r) => $r->id, $roles));
            $context->resolve($user->fresh(), $this->org->id);
            $choice = app(NavigationProfileSelector::class)->select($context);

            return [$choice['source'], $choice['code']];
        };

        $this->assertSame(['system', 'system'], $selected([$staff]));
        SettingsService::set($this->org->id, NavigationProfileSelector::DEFAULT_SETTING, $pd->id);
        $this->assertSame(['default', 'pd'], $selected([$staff]));

        NavigationProfileRole::create(['role_id' => $alpha->id, 'profile_id' => $p1->id]);
        NavigationProfileRole::create(['role_id' => $beta->id, 'profile_id' => $p2->id]);
        $this->assertSame(['role', 'p1'], $selected([$manager, $beta, $alpha]));   // a role without a profile does not count
        NavigationProfileRole::create(['role_id' => $manager->id, 'profile_id' => $p2->id]);
        $this->assertSame(['role', 'p2'], $selected([$alpha, $manager]));

        SettingsService::set($this->org->id, NavigationProfileSelector::DEFAULT_SETTING, '01J00000000000000000000000');
        $this->assertSame(['system', 'system'], $selected([$staff]));
    }

    private function navigation(User $user): array
    {
        Sanctum::actingAs($user);

        return $this->getJson('/api/v1/navigation')->assertOk()->json('data');
    }

    public function test_the_response_has_the_documented_shape_for_admin_and_staff(): void
    {
        foreach (['admin', 'staff'] as $role) {
            $data = $this->navigation($this->makeUser($role));
            $this->assertSame(['version', 'profile', 'items', 'favorites', 'recents', 'preferences'], array_keys($data));
            $this->assertSame(['id' => 'system', 'code' => 'system', 'name' => null, 'source' => 'system'], $data['profile']);
            $this->assertNotEmpty($data['items']);
            $this->assertSame(['id', 'code', 'label_key', 'label', 'labels', 'icon', 'route', 'external_url', 'open_in_new_tab', 'description_key', 'is_custom', 'children'], array_keys($data['items'][0]));
            $this->assertSame(['panel_collapsed' => false], $data['preferences']);
        }
    }

    public function test_favorites_and_recents_list_only_visible_links_in_order(): void
    {
        $this->catalog();
        $user = $this->makeUser('staff');
        $mine = ['organization_id' => $this->org->id, 'user_id' => $user->id];
        foreach (['c' => 2, 'a.one' => 1, 'a' => 0] as $code => $order) {
            DB::table('navigation_favorites')->insert($mine + ['id' => (string) Str::ulid(), 'menu_item_id' => $this->items[$code]->id, 'sort_order' => $order]);
        }
        foreach (['a.two' => 5, 'c' => 1] as $code => $minutes) {
            DB::table('navigation_recents')->insert($mine + ['id' => (string) Str::ulid(), 'menu_item_id' => $this->items[$code]->id, 'visited_at' => now()->subMinutes($minutes)]);
        }

        $data = $this->navigation($user);
        $this->assertSame(['t.a.one', 't.c'], $data['favorites']);   // the group is not a link
        $this->assertSame(['t.c', 't.a.two'], $data['recents']);
    }

    public function test_version_follows_the_visible_tree_and_nothing_is_cached_by_browsers(): void
    {
        $this->catalog();
        $user = $this->makeUser('staff');
        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/navigation');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $seen = [$response->json('data.version')];
        $this->assertSame($seen[0], $this->navigation($user)['version']);

        foreach ([['sort_order' => 8], ['icon' => 'IconHome'], ['is_custom' => true, 'label' => 'Renamed']] as $change) {
            $this->items['a.one']->update($change);   // saving a row expires the cache
            $seen[] = $this->navigation($user)['version'];
        }
        $this->assertCount(4, array_unique($seen));
    }

    public function test_query_budget_and_cache_invalidation(): void
    {
        $user = $this->makeUser('staff');
        $count = function () use ($user): int {
            $context = app(OrganizationContext::class);
            $context->resolve($user, $this->org->id);
            DB::flushQueryLog();
            DB::enableQueryLog();
            app()->call([app(NavigationController::class), 'show']);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };
        $profile = $this->profile('budget', $this->profile('budget_base'));
        SettingsService::set($this->org->id, NavigationProfileSelector::DEFAULT_SETTING, $profile->id);

        $cold = $count();
        $warm = $count();
        $this->assertLessThanOrEqual(10, $cold);
        $this->assertLessThanOrEqual(4, $warm);

        NavigationCache::bumpOrganization($this->org->id);
        $this->assertSame($cold, $count());
        NavigationCache::bumpGlobal();
        $this->assertSame($cold, $count());
    }

    public function test_a_permission_change_and_another_organization_never_reuse_a_tree(): void
    {
        $this->catalog();
        $this->items['a.one']->update(['permission_id' => Permission::where('code', 'navigation.view')->value('id')]);
        $user = $this->makeUser('staff');
        $this->assertArrayNotHasKey('a.one', $this->shape($this->navigation($user)['items'])['a']);

        Role::withoutGlobalScopes()->where('organization_id', $this->org->id)->where('code', 'staff')->firstOrFail()
            ->permissions()->attach(Permission::where('code', 'navigation.view')->value('id'));
        $this->assertArrayHasKey('a.one', $this->shape($this->navigation($user)['items'])['a']);

        $other = Organization::create(array_merge($this->org->replicate()->getAttributes(), ['name' => 'Other', 'slug' => 'other-org']));
        MenuItem::create(['code' => 't.theirs', 'label_key' => 'menu.t.theirs', 'route' => '/theirs', 'organization_id' => $other->id, 'is_custom' => true, 'label' => 'Theirs', 'is_active' => true]);
        $cache = app(NavigationCache::class);
        $codes = function (Organization $org) use ($cache): array {
            $context = new OrganizationContext;
            $context->resolveForOrganization($org);   // no user, roles or permissions: identical cache keys

            return array_column($cache->tree($context, null), 'code');
        };
        $this->assertContains('t.theirs', $codes($other));
        $this->assertNotContains('t.theirs', $codes($this->org));
    }

    public function test_hiding_is_not_authorization(): void
    {
        $admin = $this->makeUser('admin');
        $profile = $this->profile('hidden');
        $this->items['departments'] = MenuItem::where('route', '/admin/departments')->first()
            ?? MenuItem::where('route', 'like', '%departments')->firstOrFail();
        $this->override($profile, 'departments', ['is_hidden' => true]);
        SettingsService::set($this->org->id, NavigationProfileSelector::DEFAULT_SETTING, $profile->id);

        $this->assertStringNotContainsString($this->items['departments']->code.'"', json_encode($this->navigation($admin)['items']));
        $this->getJson('/api/v1/departments')->assertOk();   // hidden, still allowed

        Sanctum::actingAs($this->makeUser('staff'));
        $this->postJson('/api/v1/departments', ['name' => 'X'])->assertForbidden();   // route known, permission missing
    }
}
