<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Models\User;
use Lasabro\Core\Support\Navigation\Limits;
use Tests\TestCase;

/** T-29 and T-30: favorites, recent pages and panel state. */
class NavigationPersonalApiTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    /** @var array<string, MenuItem> */
    private array $items = [];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
        MenuItem::query()->update(['is_active' => false]);
        $group = $this->item('g', null, null);
        foreach (range(1, 30) as $n) {
            $this->item("l{$n}", $group->id, "/l{$n}");
        }
        $this->item('open', null, '/open');
        $this->item('locked', null, '/locked', 'navigation.manage');
        $this->item('external', null, null, null, 'https://example.org');
        $this->user = $this->makeUser('staff');
    }

    private function item(string $code, ?string $parent, ?string $route, ?string $permission = null, ?string $external = null): MenuItem
    {
        return $this->items[$code] = MenuItem::create([
            'code' => "t.$code", 'label_key' => "menu.t.$code", 'icon' => 'IconStar', 'route' => $route, 'external_url' => $external, 'parent_id' => $parent,
            'permission_id' => $permission ? Permission::where('code', $permission)->value('id') : null, 'sort_order' => 1, 'is_active' => true,
        ]);
    }

    private function as(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }

    private function me(?User $user = null): array
    {
        return $this->as($user ?? $this->user)->getJson('/api/v1/navigation')->assertOk()->json('data');
    }

    private function favorites(array $codes, ?User $user = null)
    {
        return $this->as($user ?? $this->user)->putJson('/api/v1/me/navigation/favorites', ['codes' => $codes]);
    }

    private function visit(string $code, ?User $user = null)
    {
        return $this->as($user ?? $this->user)->postJson('/api/v1/me/navigation/recents', ['code' => $code]);
    }

    private function rows(string $table, ?User $user = null)
    {
        return DB::table($table)->where('user_id', ($user ?? $this->user)->id);
    }

    // ------------------------------------------------------------------ T-29 favorites

    public function test_favorites_are_replaced_in_the_order_sent(): void
    {
        $this->favorites(['t.l3', 't.l1', 't.open'])->assertOk()->assertJsonPath('data.codes', ['t.l3', 't.l1', 't.open']);
        $this->assertSame(['t.l3', 't.l1', 't.open'], $this->me()['favorites']);
        $this->assertSame([0, 1, 2], $this->rows('navigation_favorites')->orderBy('sort_order')->pluck('sort_order')->map(fn ($n) => (int) $n)->all());

        $this->favorites(['t.open', 't.l1'])->assertOk();
        $this->assertSame(['t.open', 't.l1'], $this->me()['favorites']);
        $this->assertSame(2, $this->rows('navigation_favorites')->count());

        $this->favorites([])->assertOk()->assertJsonPath('data.codes', []);
        $this->assertSame([], $this->me()['favorites']);
        $this->assertSame(0, $this->rows('navigation_favorites')->count());
    }

    public function test_the_limit_is_twelve_and_codes_must_be_unique_visible_links(): void
    {
        $twelve = array_map(fn ($n) => "t.l{$n}", range(1, Limits::MAX_FAVORITES));
        $this->favorites($twelve)->assertOk();
        $this->favorites([...$twelve, 't.l13'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['codes']]]);
        $this->assertCount(12, $this->me()['favorites']);   // the refused request changed nothing

        $this->favorites(['t.open', 't.open'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['codes.0', 'codes.1']]]);
        $this->favorites(['t.open', 't.g'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['codes.1']]]);          // a group
        $this->favorites(['t.nothing'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['codes.0']]]);              // unknown
        $this->favorites(['t.open', 't.locked'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['codes.1']]]);     // no permission
        $this->favorites([['x']])->assertStatus(422);
        $this->as($this->user)->putJson('/api/v1/me/navigation/favorites', [])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['codes']]]);
        $this->assertCount(12, $this->me()['favorites']);
    }

    public function test_an_external_link_can_be_pinned_but_a_visit_to_it_is_a_visible_link_too(): void
    {
        $this->favorites(['t.external'])->assertOk();
        $this->assertSame(['t.external'], $this->me()['favorites']);
    }

    // ------------------------------------------------------------------ T-29 recents

    public function test_a_visit_is_recorded_once_and_moves_to_the_front(): void
    {
        $this->visit('t.l1')->assertNoContent();
        $this->travel(1)->minutes();
        $this->visit('t.l2')->assertNoContent();
        $this->travel(1)->minutes();
        $this->visit('t.l1')->assertNoContent();

        $this->assertSame(['t.l1', 't.l2'], $this->me()['recents']);
        $this->assertSame(2, $this->rows('navigation_recents')->count());
    }

    public function test_only_visible_links_are_recorded(): void
    {
        foreach (['t.g', 't.locked', 't.nothing'] as $code) {
            $this->visit($code)->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['code']]]);
        }
        $this->as($this->user)->postJson('/api/v1/me/navigation/recents', [])->assertStatus(422);
        $this->assertSame(0, $this->rows('navigation_recents')->count());
    }

    public function test_the_store_keeps_the_newest_twenty_and_the_response_the_newest_eight(): void
    {
        foreach (range(1, 25) as $n) {
            $this->travel(1)->minutes();
            $this->visit("t.l{$n}")->assertNoContent();
        }
        $kept = $this->rows('navigation_recents')->orderBy('visited_at')->get()->map(fn ($r) => MenuItem::find($r->menu_item_id)->code)->all();
        $this->assertSame(array_map(fn ($n) => "t.l{$n}", range(6, 25)), $kept);
        $this->assertSame(array_map(fn ($n) => "t.l{$n}", range(25, 18)), $this->me()['recents']);
        $this->assertCount(Limits::RECENTS_RETURNED, $this->me()['recents']);
    }

    public function test_clearing_recents_leaves_everything_else(): void
    {
        $this->visit('t.l1')->assertNoContent();
        $this->favorites(['t.l1'])->assertOk();
        $this->as($this->user)->deleteJson('/api/v1/me/navigation/recents')->assertNoContent();
        $this->as($this->user)->deleteJson('/api/v1/me/navigation/recents')->assertNoContent();   // again: nothing to do, still fine
        $this->assertSame([[], ['t.l1']], [$this->me()['recents'], $this->me()['favorites']]);
    }

    // ------------------------------------------------------------------ T-29 preferences

    public function test_the_panel_state_is_stored_once_per_person_and_organization(): void
    {
        $this->assertFalse($this->me()['preferences']['panel_collapsed']);
        $put = fn ($value) => $this->as($this->user)->putJson('/api/v1/me/navigation/preferences', ['panel_collapsed' => $value]);

        $put(true)->assertOk()->assertJsonPath('data.panel_collapsed', true);
        $this->assertTrue($this->me()['preferences']['panel_collapsed']);
        $put(true)->assertOk();
        $put(false)->assertOk()->assertJsonPath('data.panel_collapsed', false);
        $this->assertFalse($this->me()['preferences']['panel_collapsed']);
        $this->assertSame(1, $this->rows('user_navigation_preferences')->count());

        $this->as($this->user)->putJson('/api/v1/me/navigation/preferences', [])->assertStatus(422);
        $this->as($this->user)->putJson('/api/v1/me/navigation/preferences', ['panel_collapsed' => 'maybe'])->assertStatus(422);
    }

    // ------------------------------------------------------------------ T-30 isolation and visibility

    public function test_people_do_not_see_or_change_each_others_state(): void
    {
        $other = $this->makeUser('staff');
        $this->favorites(['t.l1'])->assertOk();
        $this->visit('t.l2')->assertNoContent();
        $this->as($this->user)->putJson('/api/v1/me/navigation/preferences', ['panel_collapsed' => true])->assertOk();

        $this->assertSame([[], [], false], [$this->me($other)['favorites'], $this->me($other)['recents'], $this->me($other)['preferences']['panel_collapsed']]);
        $this->favorites(['t.open'], $other)->assertOk();
        $this->as($other)->deleteJson('/api/v1/me/navigation/recents')->assertNoContent();
        $this->as($other)->putJson('/api/v1/me/navigation/preferences', ['panel_collapsed' => false])->assertOk();

        $mine = $this->me();
        $this->assertSame([['t.l1'], ['t.l2'], true], [$mine['favorites'], $mine['recents'], $mine['preferences']['panel_collapsed']]);
    }

    public function test_state_in_another_organization_is_never_shown_or_touched(): void
    {
        $other = Organization::create(array_merge($this->org->replicate()->getAttributes(), ['name' => 'Other', 'slug' => 'other-org']));
        $now = now();
        $theirs = ['organization_id' => $other->id, 'user_id' => $this->user->id];
        DB::table('navigation_favorites')->insert($theirs + ['id' => (string) Str::ulid(), 'menu_item_id' => $this->items['open']->id, 'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('navigation_recents')->insert($theirs + ['id' => (string) Str::ulid(), 'menu_item_id' => $this->items['open']->id, 'visited_at' => $now]);
        DB::table('user_navigation_preferences')->insert($theirs + ['id' => (string) Str::ulid(), 'panel_collapsed' => true, 'created_at' => $now, 'updated_at' => $now]);

        $data = $this->me();
        $this->assertSame([[], [], false], [$data['favorites'], $data['recents'], $data['preferences']['panel_collapsed']]);

        $this->favorites(['t.l1'])->assertOk();
        $this->visit('t.l1')->assertNoContent();
        $this->as($this->user)->putJson('/api/v1/me/navigation/preferences', ['panel_collapsed' => false])->assertOk();
        $this->as($this->user)->deleteJson('/api/v1/me/navigation/recents')->assertNoContent();

        foreach (['navigation_favorites', 'navigation_recents', 'user_navigation_preferences'] as $table) {
            $this->assertSame(1, DB::table($table)->where('organization_id', $other->id)->count(), $table);
        }
        $this->assertTrue((bool) DB::table('user_navigation_preferences')->where('organization_id', $other->id)->value('panel_collapsed'));
    }

    public function test_items_that_become_invisible_are_skipped_not_deleted(): void
    {
        $this->favorites(['t.open', 't.l1'])->assertOk();
        $this->visit('t.open')->assertNoContent();
        $this->visit('t.l1')->assertNoContent();

        $this->items['open']->update(['permission_id' => Permission::where('code', 'navigation.manage')->value('id')]);
        $data = $this->me();
        $this->assertSame([['t.l1'], ['t.l1']], [$data['favorites'], $data['recents']]);
        $this->assertSame([2, 2], [$this->rows('navigation_favorites')->count(), $this->rows('navigation_recents')->count()]);

        $this->items['open']->update(['permission_id' => null]);   // back in sight, as it was
        $this->assertSame(['t.open', 't.l1'], $this->me()['favorites']);

        $this->items['open']->update(['is_active' => false]);
        $this->assertSame(['t.l1'], $this->me()['favorites']);
        $this->assertSame(2, $this->rows('navigation_favorites')->count());
    }

    public function test_an_item_removed_for_good_takes_its_personal_rows_with_it(): void
    {
        $this->favorites(['t.l1'])->assertOk();
        $this->visit('t.l1')->assertNoContent();
        $this->items['l1']->delete();
        $this->assertSame([0, 0], [$this->rows('navigation_favorites')->count(), $this->rows('navigation_recents')->count()]);
    }

    public function test_signing_in_is_required_and_nothing_else(): void
    {
        $this->putJson('/api/v1/me/navigation/favorites', ['codes' => []])->assertUnauthorized();
        $this->postJson('/api/v1/me/navigation/recents', ['code' => 't.l1'])->assertUnauthorized();
        $this->deleteJson('/api/v1/me/navigation/recents')->assertUnauthorized();
        $this->putJson('/api/v1/me/navigation/preferences', ['panel_collapsed' => true])->assertUnauthorized();

        $bare = $this->makeUser('staff');   // no navigation permission of any kind
        Role::query()->get()->each(fn (Role $r) => $r->permissions()->detach());
        $this->favorites(['t.l1'], $bare)->assertOk();
    }
}
