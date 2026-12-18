<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Lasabro\Core\Models\AuditLog;
use Lasabro\Core\Models\Membership;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\NavigationProfile;
use Lasabro\Core\Models\NavigationProfileItem;
use Lasabro\Core\Models\NavigationProfileItemLabel;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Models\Setting;
use Lasabro\Core\Models\User;
use Lasabro\Core\Services\Navigation\NavigationProfileSelector;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Support\Navigation\Limits;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-19 to T-28: the administration API of navigation profiles and custom items. */
class NavigationAdminApiTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    /** @var array<string, MenuItem> */
    private array $items = [];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->catalog();
    }

    /** A catalog of its own: a (a.one, a.two, a.sub > a.sub.x), b (b.one), link c. The seeded rows are switched off. */
    private function catalog(): void
    {
        MenuItem::query()->update(['is_active' => false]);
        foreach ([
            ['a', null, null, 1], ['a.one', 'a', '/one', 1], ['a.two', 'a', '/two', 2], ['a.sub', 'a', null, 3], ['a.sub.x', 'a.sub', '/x', 1],
            ['b', null, null, 2], ['b.one', 'b', '/b-one', 1], ['c', null, '/c', 3],
        ] as [$code, $parent, $route, $sort]) {
            $this->items[$code] = MenuItem::create([
                'code' => "t.$code", 'label_key' => "menu.t.$code", 'icon' => 'IconStar', 'route' => $route,
                'parent_id' => $parent ? $this->items[$parent]->id : null, 'sort_order' => $sort, 'is_active' => true,
            ]);
        }
    }

    // ------------------------------------------------------------------ helpers

    private function as(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }

    private function id(string $code): string
    {
        return $this->items[$code]->id;
    }

    private function profile(string $name = 'Field staff', array $extra = []): array
    {
        return $this->as($this->admin)->postJson('/api/v1/navigation/profiles', ['name' => $name] + $extra)->assertCreated()->json('data');
    }

    private function save(string $profileId, int $version, array $items)
    {
        return $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$profileId}/items", ['version' => $version, 'items' => $items]);
    }

    private function treeOf(string $profileId): array
    {
        return $this->as($this->admin)->getJson("/api/v1/navigation/profiles/{$profileId}/tree")->assertOk()->json();
    }

    /** code => node, flattened. */
    private function flat(array $nodes): array
    {
        $out = [];
        foreach ($nodes as $n) {
            $out[$n['code']] = $n;
            $out += $this->flat($n['children']);
        }

        return $out;
    }

    private function userWith(array $permissionCodes, string $roleCode = 'nav_test'): User
    {
        $role = Role::create(['code' => $roleCode, 'name' => $roleCode, 'level' => 10]);
        $role->permissions()->sync(Permission::whereIn('code', $permissionCodes)->pluck('id')->all());
        $user = $this->makeUser('staff');
        Membership::where('user_id', $user->id)->firstOrFail()->roles()->sync([$role->id]);

        return $user;
    }

    private function inOtherOrganization(callable $make): mixed
    {
        $context = app(OrganizationContext::class);
        $other = Organization::where('slug', 'other-org')->first()
            ?? Organization::create(array_merge($this->org->replicate()->getAttributes(), ['name' => 'Other Organization', 'slug' => 'other-org']));
        $context->resolveForOrganization($other);
        try {
            return $make($other);
        } finally {
            $context->resolveForOrganization($this->org);
        }
    }

    private function audit(string $action)
    {
        return AuditLog::where('action', $action)->with('changes')->get();
    }

    private function changes(AuditLog $log): array
    {
        return $log->changes->mapWithKeys(fn ($c) => [$c->field => [$c->old_value, $c->new_value]])->all();
    }

    // ------------------------------------------------------------------ T-19 profiles

    public function test_a_profile_is_created_with_a_unique_slug_and_the_documented_shape(): void
    {
        $first = $this->profile('Field Staff');
        $this->assertSame(['id', 'code', 'name', 'description', 'base_profile_id', 'version'], array_keys($first));
        $this->assertSame(['field_staff', 'Field Staff', null, null, 1], [$first['code'], $first['name'], $first['description'], $first['base_profile_id'], $first['version']]);
        $this->assertSame('field_staff_2', $this->profile(' field staff ')['code']);
        $this->assertSame('field_staff_3', $this->profile('Field-Staff!')['code']);
        $this->assertSame('equipe_ete', $this->profile('Équipe Été')['code']);
        $this->assertSame('profile', $this->profile('日本語')['code']);

        $long = str_repeat('x', 70);
        $this->assertSame(str_repeat('x', 60), $this->profile(substr($long, 0, 70))['code']);
        $this->assertSame(str_repeat('x', 58).'_2', $this->profile($long)['code']);
    }

    public function test_the_profile_limit_and_name_rules(): void
    {
        foreach (range(1, Limits::MAX_PROFILES_PER_ORG) as $n) {
            $this->profile("P{$n}");
        }
        $this->as($this->admin)->postJson('/api/v1/navigation/profiles', ['name' => 'One too many'])
            ->assertStatus(422)->assertJsonPath('error.code', 'navigation.profile_limit');

        NavigationProfile::where('code', 'p1')->delete();
        foreach (['', '   ', "bad\nname", "bad\0name", str_repeat('a', 121)] as $name) {
            $this->as($this->admin)->postJson('/api/v1/navigation/profiles', ['name' => $name])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['name']]]);
        }
        $this->as($this->admin)->postJson('/api/v1/navigation/profiles', ['name' => str_repeat('é', 120)])->assertCreated();
    }

    public function test_a_base_is_a_profile_of_the_organization_without_a_base_of_its_own(): void
    {
        $base = $this->profile('Base');
        $child = $this->profile('Child', ['base_profile_id' => $base['id']]);
        $this->assertSame($base['id'], $child['base_profile_id']);

        foreach ([$child['id'], '01J00000000000000000000000'] as $bad) {   // a profile that has a base, one that does not exist
            $this->as($this->admin)->postJson('/api/v1/navigation/profiles', ['name' => 'X', 'base_profile_id' => $bad])
                ->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_base');
        }
        $other = $this->profile('Other');
        $patch = fn (string $id, int $version, array $body) => $this->as($this->admin)->patchJson("/api/v1/navigation/profiles/{$id}", ['version' => $version] + $body);
        $patch($other['id'], 1, ['base_profile_id' => $other['id']])->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_base');   // itself
        $patch($base['id'], 1, ['base_profile_id' => $other['id']])->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_base');   // it is a base already
        $patch($other['id'], 1, ['base_profile_id' => $base['id']])->assertOk()->assertJsonPath('data.base_profile_id', $base['id'])->assertJsonPath('data.version', 2);
        $patch($other['id'], 2, ['base_profile_id' => null])->assertOk()->assertJsonPath('data.base_profile_id', null);
    }

    public function test_update_checks_the_version_and_keeps_the_code(): void
    {
        $p = $this->profile('Original');
        $this->as($this->admin)->patchJson("/api/v1/navigation/profiles/{$p['id']}", ['version' => 1, 'name' => ' Renamed ', 'description' => 'About'])
            ->assertOk()->assertJsonPath('data.name', 'Renamed')->assertJsonPath('data.code', 'original')->assertJsonPath('data.version', 2);
        $this->as($this->admin)->patchJson("/api/v1/navigation/profiles/{$p['id']}", ['version' => 1, 'name' => 'Stale'])
            ->assertStatus(409)->assertJsonPath('error.code', 'navigation.version_conflict')->assertJsonPath('error.current_version', 2);
        $this->assertSame('Renamed', NavigationProfile::findOrFail($p['id'])->name);
        $this->as($this->admin)->patchJson("/api/v1/navigation/profiles/{$p['id']}", ['name' => 'No version'])->assertStatus(422);
        $this->as($this->admin)->patchJson("/api/v1/navigation/profiles/{$p['id']}", ['version' => 2, 'name' => "ba\nd"])->assertStatus(422);
    }

    public function test_a_profile_in_use_cannot_be_deleted(): void
    {
        $base = $this->profile('Base');
        $child = $this->profile('Child', ['base_profile_id' => $base['id']]);
        $this->as($this->admin)->deleteJson("/api/v1/navigation/profiles/{$base['id']}")->assertStatus(409)->assertJsonPath('error.code', 'navigation.profile_in_use');

        $solo = $this->profile('Solo');
        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => $solo['id']])->assertNoContent();
        $this->as($this->admin)->deleteJson("/api/v1/navigation/profiles/{$solo['id']}")->assertStatus(409)->assertJsonPath('error.code', 'navigation.profile_in_use');
        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => null])->assertNoContent();

        $this->as($this->admin)->deleteJson("/api/v1/navigation/profiles/{$solo['id']}")->assertNoContent();
        $this->as($this->admin)->deleteJson("/api/v1/navigation/profiles/{$child['id']}")->assertNoContent();
        $this->as($this->admin)->deleteJson("/api/v1/navigation/profiles/{$base['id']}")->assertNoContent();
        $this->assertSame(0, NavigationProfile::count());
    }

    public function test_deleting_a_profile_removes_its_overrides_labels_and_role_assignments(): void
    {
        $p = $this->profile('Gone');
        $role = Role::where('code', 'staff')->firstOrFail();
        $this->save($p['id'], 1, [['item_id' => $this->id('a.one'), 'icon' => 'IconHome', 'labels' => ['en' => 'One']]])->assertOk();
        $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/roles", ['role_ids' => [$role->id]])->assertOk();
        $this->as($this->admin)->deleteJson("/api/v1/navigation/profiles/{$p['id']}")->assertNoContent();

        $this->assertSame([0, 0, 0], [DB::table('navigation_profile_items')->count(), DB::table('navigation_profile_item_labels')->count(), DB::table('navigation_profile_roles')->count()]);
    }

    public function test_copy_from_copies_overrides_and_labels_but_not_roles_or_base(): void
    {
        $base = $this->profile('Base');
        $source = $this->profile('Source', ['base_profile_id' => $base['id']]);
        $role = Role::where('code', 'staff')->firstOrFail();
        $this->save($source['id'], 1, [['item_id' => $this->id('a.one'), 'sort_order' => 7, 'labels' => ['en' => 'One', 'fr' => 'Un']], ['item_id' => $this->id('c'), 'hidden' => true]])->assertOk();
        $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$source['id']}/roles", ['role_ids' => [$role->id]])->assertOk();

        $copy = $this->profile('Copy', ['copy_from' => $source['id']]);
        $this->assertNull($copy['base_profile_id']);
        $this->assertSame(2, NavigationProfileItem::where('profile_id', $copy['id'])->count());
        $this->assertSame(2, NavigationProfileItemLabel::whereIn('profile_item_id', NavigationProfileItem::where('profile_id', $copy['id'])->pluck('id'))->count());
        $this->assertSame($source['id'], DB::table('navigation_profile_roles')->where('role_id', $role->id)->value('profile_id'));

        $this->assertSame(0, NavigationProfileItem::where('profile_id', $this->profile('Blank', ['copy_from' => 'system'])['id'])->count());
        $this->as($this->admin)->postJson('/api/v1/navigation/profiles', ['name' => 'X', 'copy_from' => '01J00000000000000000000000'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['copy_from']]]);
    }

    public function test_the_list_shows_default_roles_and_override_counts(): void
    {
        $p = $this->profile('Listed');
        $role = Role::where('code', 'staff')->firstOrFail();
        $this->save($p['id'], 1, [['item_id' => $this->id('c'), 'hidden' => true]])->assertOk();
        $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/roles", ['role_ids' => [$role->id]])->assertOk();
        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => $p['id']])->assertNoContent();

        $row = $this->as($this->admin)->getJson('/api/v1/navigation/profiles')->assertOk()->json('data.0');
        $this->assertSame([true, [$role->id], 1, 2], [$row['is_default'], $row['role_ids'], $row['override_count'], $row['version']]);
    }

    // ------------------------------------------------------------------ T-20 tree

    public function test_the_system_tree_is_the_whole_catalog_unfiltered_with_flags(): void
    {
        $this->items['c']->update(['permission_id' => Permission::where('code', 'user.view')->value('id')]);
        $viewer = $this->userWith(['navigation.view']);

        $response = $this->as($viewer)->getJson('/api/v1/navigation/profiles/system/tree')->assertOk();
        $this->assertSame(['id' => 'system', 'code' => 'system', 'name' => null, 'description' => null, 'base_profile_id' => null, 'version' => 0], $response->json('profile'));
        $flat = $this->flat($response->json('data'));
        $codes = array_keys($flat);
        sort($codes);
        $this->assertSame(['t.a', 't.a.one', 't.a.sub', 't.a.sub.x', 't.a.two', 't.b', 't.b.one', 't.c'], $codes);
        $this->assertSame('user.view', $flat['t.c']['permission']);   // listed although this viewer lacks it
        $this->assertFalse($flat['t.a.one']['empty']);
        $this->assertSame(['plugin_id', 'permission', 'hidden', 'empty', 'inherited', 'overridden'], array_slice(array_keys($flat['t.a.one']), 12));
        $this->assertSame(['hidden' => false, 'parent' => false, 'sort' => false, 'icon' => false, 'labels' => false], $flat['t.a.one']['overridden']);
        $this->assertSame(['parent_id' => $this->id('a'), 'sort_order' => 1, 'icon' => 'IconStar', 'hidden' => false], $flat['t.a.one']['inherited']);
    }

    public function test_a_profile_tree_shows_effective_values_and_what_each_layer_changed(): void
    {
        $this->items['group'] = MenuItem::create(['code' => 't.empty', 'label_key' => 'menu.t.empty', 'icon' => 'IconStar', 'sort_order' => 9, 'is_active' => true]);
        $base = $this->profile('Base');
        $top = $this->profile('Top', ['base_profile_id' => $base['id']]);
        $this->save($base['id'], 1, [['item_id' => $this->id('a.two'), 'hidden' => true, 'sort_order' => 5]])->assertOk();
        $this->save($top['id'], 1, [
            ['item_id' => $this->id('a.one'), 'icon' => 'IconHome', 'labels' => ['en' => 'First']],
            ['item_id' => $this->id('b.one'), 'parent_id' => $this->id('a'), 'sort_order' => 0],
            ['item_id' => $this->id('a.two'), 'hidden' => false],   // shows again what the base hid
        ])->assertOk();

        $flat = $this->flat($this->treeOf($top['id'])['data']);
        $this->assertSame(['IconHome', ['en' => 'First'], true], [$flat['t.a.one']['icon'], $flat['t.a.one']['labels'], $flat['t.a.one']['overridden']['icon'] && $flat['t.a.one']['overridden']['labels']]);
        $this->assertSame('IconStar', $flat['t.a.one']['inherited']['icon']);
        $this->assertSame([true, false, 5], [$flat['t.a.two']['overridden']['hidden'], $flat['t.a.two']['hidden'], $flat['t.a.two']['inherited']['sort_order']]);
        $this->assertTrue($flat['t.a.two']['inherited']['hidden']);
        $this->assertSame(['a' => $this->id('a')], ['a' => $flat['t.b.one']['inherited']['parent_id'] === $this->id('b') ? $this->id('a') : null]);
        $this->assertTrue($flat['t.b.one']['overridden']['parent'] && $flat['t.b.one']['overridden']['sort']);
        $this->assertSame(['t.b.one', 't.a.one', 't.a.sub', 't.a.two'], array_column($this->flat([$this->treeOf($top['id'])['data'][0]])['t.a']['children'], 'code'));
        $this->assertTrue($flat['t.b']['empty']);        // b lost its only link and is kept in the editor
        $this->assertTrue($flat['t.empty']['empty']);
        $this->assertSame('Top', $this->treeOf($top['id'])['profile']['name']);
    }

    // ------------------------------------------------------------------ T-21 bulk save

    public function test_a_save_replaces_every_override_row_and_bumps_the_version(): void
    {
        $p = $this->profile();
        $this->save($p['id'], 1, [['item_id' => $this->id('c'), 'hidden' => true], ['item_id' => $this->id('a.one'), 'icon' => 'IconHome']])->assertOk()->assertJsonPath('data.version', 2);
        $this->assertSame(2, NavigationProfileItem::where('profile_id', $p['id'])->count());

        $this->save($p['id'], 2, [['item_id' => $this->id('a.two'), 'sort_order' => 9, 'labels' => ['en' => ' Two ', 'fr' => 'Deux']]])->assertOk()->assertJsonPath('data.version', 3);
        $rows = NavigationProfileItem::where('profile_id', $p['id'])->get();
        $this->assertSame([$this->id('a.two')], $rows->pluck('menu_item_id')->all());
        $this->assertSame(['Deux', 'Two'], NavigationProfileItemLabel::where('profile_item_id', $rows[0]->id)->orderBy('label')->pluck('label')->all());

        $this->save($p['id'], 3, [])->assertOk()->assertJsonPath('data.version', 4);
        $this->assertSame(0, NavigationProfileItem::where('profile_id', $p['id'])->count());
    }

    public function test_entries_equal_to_the_inherited_state_are_dropped(): void
    {
        $base = $this->profile('Base');
        $top = $this->profile('Top', ['base_profile_id' => $base['id']]);
        $this->save($base['id'], 1, [['item_id' => $this->id('a.one'), 'sort_order' => 4, 'icon' => 'IconHome'], ['item_id' => $this->id('c'), 'hidden' => true]])->assertOk();

        $this->save($top['id'], 1, [
            ['item_id' => $this->id('a.one'), 'sort_order' => 4, 'icon' => 'IconHome', 'parent_id' => $this->id('a')],   // same as the base
            ['item_id' => $this->id('a.two')],                                                                           // nothing set
            ['item_id' => $this->id('b.one'), 'parent_id' => $this->id('b'), 'sort_order' => 1, 'icon' => 'IconStar'],   // same as the system
            ['item_id' => $this->id('c'), 'hidden' => false],                                                            // differs: shows what the base hid
            ['item_id' => $this->id('a.sub.x'), 'sort_order' => 2],
        ])->assertOk();

        $this->assertEqualsCanonicalizing([$this->id('c'), $this->id('a.sub.x')], NavigationProfileItem::where('profile_id', $top['id'])->pluck('menu_item_id')->all());
    }

    public static function badStructures(): iterable
    {
        yield 'under a link' => [[['b.one', 'c']], 0];
        yield 'a cycle of two entries' => [[['a', 'a.sub'], ['a.sub', 'a']], 0];
        yield 'under itself' => [[['a.sub', 'a.sub']], 0];
        yield 'a group on level three' => [[['b', 'a.sub']], 0];
        yield 'a subtree below level three' => [[['a', 'b']], 0];
        yield 'second entry is the bad one' => [[['b.one', 'a'], ['a.two', 'c']], 1];
    }

    #[DataProvider('badStructures')]
    public function test_structural_errors_are_reported_per_entry_and_nothing_is_saved(array $moves, int $badIndex): void
    {
        $p = $this->profile();
        $items = array_map(fn ($m) => ['item_id' => $this->id($m[0]), 'parent_id' => $this->id($m[1])], $moves);

        $this->save($p['id'], 1, $items)->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_structure')->assertJsonStructure(['error' => ['details' => ["items.{$badIndex}.parent_id"]]]);
        $this->assertSame(0, NavigationProfileItem::where('profile_id', $p['id'])->count());
        $this->assertSame(1, NavigationProfile::findOrFail($p['id'])->version);
    }

    public function test_a_move_to_the_module_level_or_into_a_group_is_accepted(): void
    {
        $p = $this->profile();
        $this->save($p['id'], 1, [['item_id' => $this->id('b.one'), 'parent_id' => $this->id('a.sub')], ['item_id' => $this->id('a.one'), 'parent_id' => null]])->assertOk();
        $flat = $this->flat($this->treeOf($p['id'])['data']);
        $this->assertSame([$this->id('a.sub'), null], [$flat['t.b.one']['inherited']['parent_id'] === $this->id('b') ? $this->id('a.sub') : 'x', $flat['t.a.one']['inherited']['parent_id'] === $this->id('a') ? null : 'x']);
        $this->assertTrue($flat['t.b']['empty']);
    }

    public function test_invalid_bodies_are_refused(): void
    {
        $p = $this->profile();
        $other = $this->id('c');
        $cases = [
            'unknown item' => [[['item_id' => '01J00000000000000000000000']], 'items.0.item_id'],
            'repeated item' => [[['item_id' => $other, 'hidden' => true], ['item_id' => $other, 'sort_order' => 1]], 'items.1.item_id'],
            'unknown parent' => [[['item_id' => $other, 'parent_id' => '01J00000000000000000000000']], 'items.0.parent_id'],
            'route cannot be set' => [[['item_id' => $other, 'route' => '/elsewhere']], 'items.0.route'],
            'permission cannot be set' => [[['item_id' => $other, 'permission' => 'x']], 'items.0.permission'],
            'plugin cannot be set' => [[['item_id' => $other, 'plugin_id' => 'x']], 'items.0.plugin_id'],
            'bad icon' => [[['item_id' => $other, 'icon' => 'star']], 'items.0.icon'],
            'bad sort' => [[['item_id' => $other, 'sort_order' => Limits::SORT_MAX + 1]], 'items.0.sort_order'],
            'bad label' => [[['item_id' => $other, 'labels' => ['en' => "a\nb"]]], 'items.0.labels.en'],
            'unknown language' => [[['item_id' => $other, 'labels' => ['zz' => 'Nope']]], 'items.0.labels.zz'],
            'too many' => [array_fill(0, 501, ['item_id' => $other]), 'items'],
        ];
        foreach ($cases as $name => [$items, $field]) {
            $this->save($p['id'], 1, $items)->assertStatus(422)->assertJsonStructure(['error' => ['details' => [$field]]]);
        }
        $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/items", ['items' => []])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['version']]]);
        $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/items", ['version' => 1])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['items']]]);
        $this->assertSame(1, NavigationProfile::findOrFail($p['id'])->version);
    }

    public function test_the_system_navigation_is_read_only(): void
    {
        $this->save('system', 0, [])->assertStatus(422)->assertJsonPath('error.code', 'navigation.system_readonly');
    }

    public function test_a_stale_version_conflicts_and_leaves_the_data_untouched(): void
    {
        $p = $this->profile();
        $this->save($p['id'], 1, [['item_id' => $this->id('c'), 'hidden' => true]])->assertOk();
        $this->save($p['id'], 1, [['item_id' => $this->id('a.one'), 'hidden' => true]])
            ->assertStatus(409)->assertJsonPath('error.code', 'navigation.version_conflict')->assertJsonPath('error.current_version', 2);
        $this->assertSame([$this->id('c')], NavigationProfileItem::where('profile_id', $p['id'])->pluck('menu_item_id')->all());
        $this->assertSame(2, NavigationProfile::findOrFail($p['id'])->version);
    }

    public function test_a_failure_in_the_middle_of_a_save_rolls_everything_back(): void
    {
        $p = $this->profile();
        $this->save($p['id'], 1, [['item_id' => $this->id('c'), 'hidden' => true]])->assertOk();

        $created = 0;
        NavigationProfileItemLabel::creating(function () use (&$created) {
            if (++$created === 2) {
                throw new \RuntimeException('disk full');
            }
        });
        $this->save($p['id'], 2, [['item_id' => $this->id('a.one'), 'labels' => ['en' => 'One', 'fr' => 'Un']], ['item_id' => $this->id('a.two'), 'hidden' => true]])->assertStatus(500);
        NavigationProfileItemLabel::flushEventListeners();

        $this->assertSame([$this->id('c')], NavigationProfileItem::where('profile_id', $p['id'])->pluck('menu_item_id')->all());
        $this->assertSame(0, DB::table('navigation_profile_item_labels')->count());
        $this->assertSame(2, NavigationProfile::findOrFail($p['id'])->version);
        $this->assertCount(1, $this->audit('navigation_item.overrides_saved'));
    }

    public function test_a_saved_profile_changes_what_its_people_see_at_once(): void
    {
        $p = $this->profile();
        $staff = $this->makeUser('staff');
        $role = Role::where('code', 'staff')->firstOrFail();
        $codes = fn () => array_keys($this->flat($this->as($staff)->getJson('/api/v1/navigation')->json('data.items')));
        $this->assertContains('t.c', $codes());

        $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/roles", ['role_ids' => [$role->id]])->assertOk();
        $this->save($p['id'], 1, [['item_id' => $this->id('c'), 'hidden' => true]])->assertOk();
        $this->assertNotContains('t.c', $codes());
        $this->assertSame('role', $this->as($staff)->getJson('/api/v1/navigation')->json('data.profile.source'));
    }

    // ------------------------------------------------------------------ T-22 roles, T-23 default

    public function test_a_role_belongs_to_one_profile_and_assigning_moves_it(): void
    {
        $one = $this->profile('One');
        $two = $this->profile('Two');
        [$staff, $manager] = [Role::where('code', 'staff')->firstOrFail(), Role::where('code', 'manager')->firstOrFail()];
        $assign = fn (array $p, array $roles) => $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/roles", ['role_ids' => $roles]);
        $holders = fn (array $p) => DB::table('navigation_profile_roles')->where('profile_id', $p['id'])->orderBy('role_id')->pluck('role_id')->all();

        $assign($one, [$staff->id, $manager->id])->assertOk()->assertJsonPath('data.role_ids', [$staff->id, $manager->id]);
        $assign($two, [$staff->id])->assertOk();
        $this->assertSame([$manager->id], $holders($one));
        $this->assertSame([$staff->id], $holders($two));
        $assign($one, [])->assertOk();
        $this->assertSame([], $holders($one));
        $assign($two, [$staff->id])->assertOk();   // repeating changes nothing
        $this->assertSame([$staff->id], $holders($two));
        $this->assertSame($this->org->id, DB::table('navigation_profile_roles')->value('organization_id'));
    }

    public function test_role_ids_are_checked(): void
    {
        $p = $this->profile();
        $staff = Role::where('code', 'staff')->firstOrFail();
        $foreign = $this->inOtherOrganization(fn () => Role::create(['code' => 'foreign', 'name' => 'Foreign', 'level' => 5]));
        $put = fn (array $ids) => $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/roles", ['role_ids' => $ids]);

        $put([$staff->id, $foreign->id])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['role_ids.1']]]);
        $put([$staff->id, $staff->id])->assertStatus(422);
        $put(['01J00000000000000000000000'])->assertStatus(422);
        $put(array_fill(0, 201, $staff->id))->assertStatus(422);
        $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/roles", [])->assertStatus(422);
        $this->assertSame(0, DB::table('navigation_profile_roles')->count());
        $this->as($this->admin)->putJson('/api/v1/navigation/profiles/system/roles', ['role_ids' => []])->assertNotFound();
    }

    public function test_the_default_profile_is_set_cleared_and_used(): void
    {
        $p = $this->profile();
        $user = $this->userWith([]);
        $source = fn () => $this->as($user)->getJson('/api/v1/navigation')->json('data.profile');

        $this->assertSame('system', $source()['source']);
        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => $p['id']])->assertNoContent();
        $this->assertSame(['default', $p['id']], [$source()['source'], $source()['id']]);
        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => null])->assertNoContent();
        $this->assertSame('system', $source()['source']);
        $this->assertSame('', Setting::where('key', NavigationProfileSelector::DEFAULT_SETTING)->value('value_text'));

        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => '01J00000000000000000000000'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['profile_id']]]);
        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', [])->assertStatus(422);
    }

    // ------------------------------------------------------------------ T-24 custom items

    private function custom(array $body)
    {
        return $this->as($this->admin)->postJson('/api/v1/navigation/custom-items', $body);
    }

    private function link(array $extra = []): array
    {
        return $extra + ['kind' => 'route', 'label' => 'Staff handbook', 'icon' => 'IconBook', 'route' => '/handbook'];
    }

    public function test_every_kind_is_created_with_server_made_fields(): void
    {
        $group = $this->custom(['kind' => 'group', 'label' => ' Resources ', 'icon' => 'IconFolder', 'sort_order' => 5, 'labels' => ['fr' => 'Ressources']])->assertCreated()->json('data');
        $this->assertSame(['group', 'Resources', ['fr' => 'Ressources'], null, null, false, 5], [$group['kind'], $group['label'], $group['labels'], $group['route'], $group['external_url'], $group['open_in_new_tab'], $group['sort_order']]);
        $this->assertMatchesRegularExpression('/^custom\.[0-9a-z]{26}$/', $group['code']);

        $link = $this->custom($this->link(['parent_id' => $group['id'], 'open_in_new_tab' => true, 'permission_code' => 'dashboard.view']))->assertCreated()->json('data');
        $this->assertSame([false, 'dashboard.view', 100, $group['id']], [$link['open_in_new_tab'], $link['permission_code'], $link['sort_order'], $link['parent_id']]);   // new tab is for external links only

        $external = $this->custom(['kind' => 'external', 'label' => 'Intranet', 'icon' => 'IconWorld', 'external_url' => 'https://intranet.example.org/home', 'open_in_new_tab' => false])->assertCreated()->json('data');
        $this->assertSame([true, null], [$external['open_in_new_tab'], $external['route']]);

        $row = MenuItem::findOrFail($link['id']);
        $this->assertSame([$this->org->id, null, true, true, $this->admin->id], [$row->organization_id, $row->plugin_id, $row->is_custom, $row->is_active, $row->created_by]);
        $this->assertSame(['t' => 1], ['t' => (int) (MenuItem::where('code', $link['code'])->count())]);
    }

    public static function unsafeInputs(): iterable
    {
        yield 'route with a host' => [['route' => '//evil.example'], 'route'];
        yield 'api route' => [['route' => '/api/v1/users'], 'route'];
        yield 'login route' => [['route' => '/login'], 'route'];
        yield 'route with traversal' => [['route' => '/a/../b'], 'route'];
        yield 'route with a query' => [['route' => '/a?b=1'], 'route'];
        yield 'route not a path' => [['route' => 'handbook'], 'route'];
        yield 'icon not an icon' => [['icon' => 'book'], 'icon'];
        yield 'icon with a symbol' => [['icon' => 'IconBook!'], 'icon'];
        yield 'empty label' => [['label' => ' '], 'label'];
        yield 'label with a line break' => [['label' => "a\nb"], 'label'];
        yield 'long label' => [['label' => str_repeat('a', 81)], 'label'];
        yield 'translation with a control character' => [['labels' => ['en' => "a\0b"]], 'labels.en'];
        yield 'sort order too high' => [['sort_order' => Limits::SORT_MAX + 1], 'sort_order'];
    }

    #[DataProvider('unsafeInputs')]
    public function test_unsafe_input_is_refused_on_create_and_update(array $change, string $field): void
    {
        $before = MenuItem::where('is_custom', true)->count();
        $this->custom($this->link($change))->assertStatus(422)->assertJsonStructure(['error' => ['details' => [$field]]]);
        $this->assertSame($before, MenuItem::where('is_custom', true)->count());

        $id = $this->custom($this->link())->assertCreated()->json('data.id');
        $this->as($this->admin)->patchJson("/api/v1/navigation/custom-items/{$id}", $change)->assertStatus(422)->assertJsonStructure(['error' => ['details' => [$field]]]);
        $this->assertSame('/handbook', MenuItem::findOrFail($id)->route);
    }

    public function test_external_addresses_must_be_plain_https(): void
    {
        foreach (['http://a.example', 'ftp://a.example', 'javascript:alert(1)', 'https://u:p@a.example', 'https://a.example/a b', '//a.example', 'HTTPS://A.EXAMPLE', str_repeat('a', 501)] as $url) {
            $this->custom(['kind' => 'external', 'label' => 'X', 'icon' => 'IconWorld', 'external_url' => $url])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['external_url']]]);
        }
        $this->custom(['kind' => 'external', 'label' => 'X', 'icon' => 'IconWorld'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['external_url']]]);
        $this->custom(['kind' => 'route', 'label' => 'X', 'icon' => 'IconBook'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['route']]]);
        $this->custom(['kind' => 'page', 'label' => 'X', 'icon' => 'IconBook'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['kind']]]);
        $this->custom($this->link(['permission_code' => 'no.such']))->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['permission_code']]]);
        $this->custom($this->link(['labels' => ['zz' => 'Nope']]))->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['labels.zz']]]);
    }

    public function test_placement_follows_the_three_level_rules(): void
    {
        $this->custom($this->link(['parent_id' => $this->id('c')]))->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_structure');            // under a link
        $this->custom($this->link(['parent_id' => '01J00000000000000000000000']))->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['parent_id']]]);            // unknown
        $this->custom(['kind' => 'group', 'label' => 'G', 'icon' => 'IconFolder', 'parent_id' => $this->id('a.sub')])->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_structure');   // a group on level 3
        $this->custom($this->link(['parent_id' => $this->id('a.sub')]))->assertCreated();                                                                   // a link on level 3
        $this->custom(['kind' => 'group', 'label' => 'G', 'icon' => 'IconFolder', 'parent_id' => $this->id('a')])->assertCreated();                       // a group on level 2
    }

    public function test_an_item_is_updated_moved_and_kept_within_its_kind(): void
    {
        $group = $this->custom(['kind' => 'group', 'label' => 'G', 'icon' => 'IconFolder'])->assertCreated()->json('data');
        $other = $this->custom(['kind' => 'group', 'label' => 'H', 'icon' => 'IconFolder'])->assertCreated()->json('data');
        $link = $this->custom($this->link(['parent_id' => $group['id'], 'labels' => ['en' => 'Handbook']]))->assertCreated()->json('data');
        $patch = fn (string $id, array $body) => $this->as($this->admin)->patchJson("/api/v1/navigation/custom-items/{$id}", $body);

        $patch($link['id'], ['kind' => 'group'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['kind']]]);
        $this->assertSame('/handbook', MenuItem::findOrFail($link['id'])->route);
        $patch($link['id'], ['route' => '/manual', 'label' => 'Manual', 'icon' => 'IconHome', 'sort_order' => 3, 'parent_id' => $other['id'], 'labels' => ['fr' => 'Manuel'], 'permission_code' => 'dashboard.view'])
            ->assertOk()->assertJsonPath('data.route', '/manual')->assertJsonPath('data.labels', ['fr' => 'Manuel'])->assertJsonPath('data.parent_id', $other['id'])->assertJsonPath('data.permission_code', 'dashboard.view');
        $patch($link['id'], ['external_url' => 'https://a.example'])->assertOk()->assertJsonPath('data.external_url', null);   // a link of one kind keeps it
        $patch($link['id'], ['permission_code' => null, 'parent_id' => null])->assertOk()->assertJsonPath('data.permission_code', null)->assertJsonPath('data.parent_id', null);

        $patch($group['id'], ['parent_id' => $link['id']])->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_structure');   // under a link
        $patch($group['id'], ['parent_id' => $group['id']])->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_structure');   // under itself
        $patch($group['id'], ['parent_id' => $other['id']])->assertOk();
        $patch($other['id'], ['parent_id' => $group['id']])->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_structure');   // under its own child
        $this->as($this->admin)->postJson('/api/v1/navigation/custom-items', $this->link(['parent_id' => $group['id']]))->assertCreated();
        $patch($other['id'], ['parent_id' => $this->id('a')])->assertStatus(422)->assertJsonPath('error.code', 'navigation.invalid_structure');   // its subtree would reach level 4
    }

    public function test_the_custom_item_limit(): void
    {
        $rows = [];
        foreach (range(1, Limits::MAX_CUSTOM_ITEMS_PER_ORG) as $n) {
            $rows[] = ['id' => (string) Str::ulid(), 'organization_id' => $this->org->id, 'code' => "custom.bulk{$n}", 'label_key' => 'menu.custom', 'label' => "B{$n}",
                'icon' => 'IconStar', 'route' => "/b{$n}", 'is_custom' => true, 'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()];
        }
        MenuItem::insert($rows);
        $this->custom($this->link())->assertStatus(422)->assertJsonPath('error.code', 'navigation.custom_limit');
    }

    public function test_deleting_needs_no_children_and_removes_what_hangs_on_the_item(): void
    {
        $group = $this->custom(['kind' => 'group', 'label' => 'G', 'icon' => 'IconFolder'])->assertCreated()->json('data');
        $link = $this->custom($this->link(['parent_id' => $group['id'], 'labels' => ['en' => 'Handbook']]))->assertCreated()->json('data');
        $this->as($this->admin)->deleteJson("/api/v1/navigation/custom-items/{$group['id']}")->assertStatus(409)->assertJsonPath('error.code', 'navigation.item_has_children');

        $p = $this->profile();
        $this->save($p['id'], 1, [['item_id' => $link['id'], 'hidden' => true]])->assertOk();
        DB::table('navigation_favorites')->insert(['id' => (string) Str::ulid(), 'organization_id' => $this->org->id, 'user_id' => $this->admin->id, 'menu_item_id' => $link['id'], 'sort_order' => 0]);

        $this->as($this->admin)->deleteJson("/api/v1/navigation/custom-items/{$link['id']}")->assertNoContent();
        $this->as($this->admin)->deleteJson("/api/v1/navigation/custom-items/{$group['id']}")->assertNoContent();
        $this->assertSame([0, 0, 0, 0], [MenuItem::where('is_custom', true)->count(), DB::table('menu_item_labels')->count(), NavigationProfileItem::count(), DB::table('navigation_favorites')->count()]);
    }

    public function test_only_custom_items_of_this_organization_can_be_changed(): void
    {
        $declared = $this->id('c');
        $this->as($this->admin)->patchJson("/api/v1/navigation/custom-items/{$declared}", ['label' => 'X'])->assertNotFound();
        $this->as($this->admin)->deleteJson("/api/v1/navigation/custom-items/{$declared}")->assertNotFound();
        $this->as($this->admin)->deleteJson('/api/v1/navigation/custom-items/01J00000000000000000000000')->assertNotFound();
        $this->assertTrue(MenuItem::whereKey($declared)->exists());
    }

    public function test_a_custom_item_without_a_permission_is_visible_to_every_member(): void
    {
        $open = $this->custom($this->link(['label' => 'Open link', 'route' => '/open']))->assertCreated()->json('data');
        $closed = $this->custom($this->link(['label' => 'Closed link', 'route' => '/closed', 'permission_code' => 'navigation.manage']))->assertCreated()->json('data');
        $codes = array_keys($this->flat($this->as($this->userWith([]))->getJson('/api/v1/navigation')->json('data.items')));

        $this->assertContains($open['code'], $codes);
        $this->assertNotContains($closed['code'], $codes);
    }

    // ------------------------------------------------------------------ T-25 preview

    public function test_preview_uses_the_permissions_of_the_role_and_nothing_of_the_previewer(): void
    {
        $this->items['c']->update(['permission_id' => Permission::where('code', 'user.view')->value('id')]);
        $this->items['b.one']->update(['permission_id' => Permission::where('code', 'navigation.manage')->value('id')]);
        $withUsers = Role::create(['code' => 'with_users', 'name' => 'With users', 'level' => 5]);
        $withUsers->permissions()->sync(Permission::where('code', 'user.view')->pluck('id')->all());
        $viewer = $this->userWith(['navigation.view']);
        $preview = fn (User $who, string $role, string $profile = 'system') => array_keys($this->flat($this->as($who)->getJson("/api/v1/navigation/profiles/{$profile}/preview?role_id={$role}")->assertOk()->json('data.items')));

        $this->assertEqualsCanonicalizing(['t.a', 't.a.one', 't.a.two', 't.a.sub', 't.a.sub.x', 't.c'], $preview($viewer, $withUsers->id));   // the previewer holds user.view neither way
        $this->assertSame($preview($this->admin, $withUsers->id), $preview($viewer, $withUsers->id));
        $this->assertContains('t.b.one', $preview($viewer, Role::where('code', 'admin')->firstOrFail()->id));                                   // the role has it, the previewer has not
    }

    public function test_preview_resolves_the_saved_profile_only(): void
    {
        $p = $this->profile();
        $staff = Role::where('code', 'staff')->firstOrFail()->id;
        $this->save($p['id'], 1, [['item_id' => $this->id('c'), 'hidden' => true]])->assertOk();
        $codes = fn (string $profile) => array_keys($this->flat($this->as($this->admin)->getJson("/api/v1/navigation/profiles/{$profile}/preview?role_id={$staff}")->json('data.items')));

        $this->assertNotContains('t.c', $codes($p['id']));
        $this->assertContains('t.c', $codes('system'));
        $this->as($this->admin)->getJson("/api/v1/navigation/profiles/{$p['id']}/preview")->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['role_id']]]);
        $this->as($this->admin)->getJson("/api/v1/navigation/profiles/{$p['id']}/preview?role_id=01J00000000000000000000000")->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['role_id']]]);
    }

    // ------------------------------------------------------------------ T-26 isolation

    public function test_nothing_of_another_organization_is_reachable(): void
    {
        [$theirProfile, $theirRole, $theirItem] = $this->inOtherOrganization(function (Organization $other) {
            $profile = NavigationProfile::create(['code' => 'theirs', 'name' => 'Secret Profile Name']);
            $role = Role::create(['code' => 'theirs', 'name' => 'Their Role', 'level' => 5]);
            $item = MenuItem::create(['organization_id' => $other->id, 'code' => 'custom.theirs', 'label_key' => 'menu.custom', 'label' => 'Secret Item Label', 'icon' => 'IconStar', 'route' => '/theirs', 'is_custom' => true, 'is_active' => true]);

            return [$profile, $role, $item];
        });
        $mine = $this->profile('Mine');
        $theirs = $theirProfile->id;

        $notFound = [
            ['getJson', "/api/v1/navigation/profiles/{$theirs}/tree", []],
            ['getJson', "/api/v1/navigation/profiles/{$theirs}/preview?role_id={$theirRole->id}", []],
            ['patchJson', "/api/v1/navigation/profiles/{$theirs}", ['version' => 1, 'name' => 'Taken']],
            ['deleteJson', "/api/v1/navigation/profiles/{$theirs}", []],
            ['putJson', "/api/v1/navigation/profiles/{$theirs}/items", ['version' => 1, 'items' => []]],
            ['putJson', "/api/v1/navigation/profiles/{$theirs}/roles", ['role_ids' => []]],
            ['patchJson', "/api/v1/navigation/custom-items/{$theirItem->id}", ['label' => 'Taken']],
            ['deleteJson', "/api/v1/navigation/custom-items/{$theirItem->id}", []],
        ];
        foreach ($notFound as [$method, $uri, $body]) {
            $response = $this->as($this->admin)->{$method}($uri, $body);
            $this->assertSame(404, $response->getStatusCode(), "{$method} {$uri}");
            $this->assertStringNotContainsString('Secret', $response->getContent());
        }

        $refused = [
            ['putJson', "/api/v1/navigation/profiles/{$mine['id']}/roles", ['role_ids' => [$theirRole->id]]],
            ['putJson', '/api/v1/navigation/default-profile', ['profile_id' => $theirs]],
            ['postJson', '/api/v1/navigation/profiles', ['name' => 'X', 'base_profile_id' => $theirs]],
            ['postJson', '/api/v1/navigation/profiles', ['name' => 'X', 'copy_from' => $theirs]],
            ['putJson', "/api/v1/navigation/profiles/{$mine['id']}/items", ['version' => 1, 'items' => [['item_id' => $theirItem->id, 'hidden' => true]]]],
            ['putJson', "/api/v1/navigation/profiles/{$mine['id']}/items", ['version' => 1, 'items' => [['item_id' => $this->id('c'), 'parent_id' => $theirItem->id]]]],
            ['postJson', '/api/v1/navigation/custom-items', $this->link(['parent_id' => $theirItem->id])],
            ['getJson', "/api/v1/navigation/profiles/{$mine['id']}/preview?role_id={$theirRole->id}", []],
        ];
        foreach ($refused as [$method, $uri, $body]) {
            $response = $this->as($this->admin)->{$method}($uri, $body);
            $this->assertSame(422, $response->getStatusCode(), "{$method} {$uri}");
            $this->assertStringNotContainsString('Secret', $response->getContent());
        }

        $this->assertSame(['Mine'], array_column($this->as($this->admin)->getJson('/api/v1/navigation/profiles')->json('data'), 'name'));
        $this->assertStringNotContainsString('Secret', $this->as($this->admin)->getJson('/api/v1/navigation/profiles/system/tree')->getContent());
        $this->assertStringNotContainsString('Secret', $this->as($this->admin)->getJson('/api/v1/navigation')->getContent());
        $this->assertSame('Secret Profile Name', NavigationProfile::withoutGlobalScopes()->findOrFail($theirs)->name);
    }

    // ------------------------------------------------------------------ T-27 permissions

    public function test_the_permission_matrix(): void
    {
        $p = $this->profile();
        $q = $this->profile('Second');   // the rename uses its own profile, so the two version checks do not meet
        $item = $this->custom($this->link())->assertCreated()->json('data.id');
        $role = Role::where('code', 'staff')->firstOrFail()->id;
        $reads = [['getJson', '/api/v1/navigation/profiles', []], ['getJson', "/api/v1/navigation/profiles/{$p['id']}/tree", []], ['getJson', "/api/v1/navigation/profiles/{$p['id']}/preview?role_id={$role}", []]];
        $writes = [
            ['postJson', '/api/v1/navigation/profiles', ['name' => 'N']],
            ['patchJson', "/api/v1/navigation/profiles/{$q['id']}", ['version' => 1, 'name' => 'N']],
            ['putJson', "/api/v1/navigation/profiles/{$p['id']}/items", ['version' => 1, 'items' => []]],
            ['putJson', "/api/v1/navigation/profiles/{$p['id']}/roles", ['role_ids' => []]],
            ['putJson', '/api/v1/navigation/default-profile', ['profile_id' => null]],
            ['postJson', '/api/v1/navigation/custom-items', $this->link()],
            ['patchJson', "/api/v1/navigation/custom-items/{$item}", ['label' => 'N']],
            ['deleteJson', "/api/v1/navigation/custom-items/{$item}", []],
            ['deleteJson', "/api/v1/navigation/profiles/{$p['id']}", []],
        ];
        $status = fn (User $who, array $call) => $this->as($who)->{$call[0]}($call[1], $call[2])->getStatusCode();

        $none = $this->userWith([], 'nav_none');
        foreach ([...$reads, ...$writes] as $call) {
            $this->as($none)->{$call[0]}($call[1], $call[2])->assertForbidden()->assertJsonPath('error.code', 'forbidden');
        }
        $view = $this->userWith(['navigation.view'], 'nav_view');
        foreach ($reads as $call) {
            $this->assertSame(200, $status($view, $call), $call[1]);
        }
        foreach ($writes as $call) {
            $this->as($view)->{$call[0]}($call[1], $call[2])->assertForbidden();
        }
        $manage = $this->userWith(['navigation.view', 'navigation.manage'], 'nav_manage');
        foreach ($writes as $call) {
            $this->assertContains($status($manage, $call), [200, 201, 204], $call[0].' '.$call[1]);
        }
        // Managing without viewing: the writes work, the reads do not.
        $manageOnly = $this->userWith(['navigation.manage'], 'nav_manage_only');
        $this->as($manageOnly)->getJson('/api/v1/navigation/profiles')->assertForbidden();
        $this->as($this->makeUser('staff'))->getJson('/api/v1/navigation')->assertOk();   // reading one's own navigation needs nothing
    }

    public function test_hiding_is_not_authorization_for_the_api_routes(): void
    {
        $this->items['departments'] = MenuItem::where('route', 'like', '%departments')->firstOrFail();
        $this->items['departments']->update(['is_active' => true]);
        $p = $this->profile();
        $this->save($p['id'], 1, [['item_id' => $this->items['departments']->id, 'hidden' => true]])->assertOk();
        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => $p['id']])->assertNoContent();

        $this->assertStringNotContainsString($this->items['departments']->code, json_encode($this->as($this->admin)->getJson('/api/v1/navigation')->json('data.items')));
        $this->as($this->admin)->getJson('/api/v1/departments')->assertOk();             // hidden, still allowed
        $this->as($this->userWith([], 'nav_plain'))->getJson('/api/v1/departments')->assertForbidden();   // never listed to this person, still refused
    }

    // ------------------------------------------------------------------ T-28 audit

    public function test_each_action_writes_one_audit_record_with_the_specified_fields(): void
    {
        $base = $this->profile('Base');
        $this->assertCount(1, $this->audit('navigation_profile.created'));
        $created = $this->audit('navigation_profile.created')[0];
        $this->assertSame('NavigationProfile', $created->entity_type);
        $this->assertSame(['name' => [null, 'Base'], 'code' => [null, 'base']], $this->changes($created));

        $p = $this->profile('Child', ['base_profile_id' => $base['id']]);
        $this->assertSame($base['id'], $this->changes($this->audit('navigation_profile.created')[1])['base_profile_id'][1]);

        $this->as($this->admin)->patchJson("/api/v1/navigation/profiles/{$p['id']}", ['version' => 1, 'name' => 'Kid', 'description' => 'D'])->assertOk();
        $updated = $this->audit('navigation_profile.updated');
        $this->assertCount(1, $updated);
        $this->assertSame(['name' => ['Child', 'Kid'], 'description' => [null, 'D']], $this->changes($updated[0]));

        $role = Role::where('code', 'staff')->firstOrFail();
        $this->as($this->admin)->putJson("/api/v1/navigation/profiles/{$p['id']}/roles", ['role_ids' => [$role->id]])->assertOk();
        $this->assertSame(['roles' => ['', 'staff']], $this->changes($this->audit('navigation_profile.roles_assigned')[0]));

        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => $p['id']])->assertNoContent();
        $this->as($this->admin)->putJson('/api/v1/navigation/default-profile', ['profile_id' => null])->assertNoContent();
        [$set, $cleared] = [$this->audit('navigation_profile.set_default')[0], $this->audit('navigation_profile.set_default')[1]];
        $this->assertSame([$p['id'], $p['id'], null], [$set->entity_id, $this->changes($set)['default_profile_id'][1], $cleared->entity_id]);
        $this->assertNull($cleared->entity_type);
        $this->assertSame([$p['id'], null], $this->changes($cleared)['default_profile_id']);

        $this->save($p['id'], 2, [
            ['item_id' => $this->id('c'), 'hidden' => true], ['item_id' => $this->id('b.one'), 'parent_id' => $this->id('a'), 'sort_order' => 0],
            ['item_id' => $this->id('a.one'), 'icon' => 'IconHome', 'labels' => ['en' => 'One']],
        ])->assertOk();
        $saved = $this->audit('navigation_item.overrides_saved');
        $this->assertCount(1, $saved);
        $this->assertSame(['version' => ['2', '3'], 'hidden' => [null, '1'], 'moved' => [null, '1'], 'reordered' => [null, '1'], 'renamed' => [null, '1'], 'reiconed' => [null, '1']], $this->changes($saved[0]));

        $this->as($this->admin)->deleteJson("/api/v1/navigation/profiles/{$p['id']}")->assertNoContent();
        $deleted = $this->audit('navigation_profile.deleted');
        $this->assertCount(1, $deleted);
        $this->assertSame(['name' => ['Kid', null], 'code' => ['child', null]], $this->changes($deleted[0]));
    }

    public function test_custom_item_changes_are_audited_and_failed_requests_are_not(): void
    {
        $id = $this->custom($this->link(['permission_code' => 'dashboard.view']))->assertCreated()->json('data.id');
        $created = $this->audit('navigation_item.created');
        $this->assertCount(1, $created);
        $this->assertSame(['MenuItem', $id], [$created[0]->entity_type, $created[0]->entity_id]);
        $this->assertSame(['label' => [null, 'Staff handbook'], 'icon' => [null, 'IconBook'], 'route' => [null, '/handbook'], 'permission' => [null, 'dashboard.view']], $this->changes($created[0]));

        $this->as($this->admin)->patchJson("/api/v1/navigation/custom-items/{$id}", ['route' => '/manual', 'permission_code' => null])->assertOk();
        $this->assertSame(['route' => ['/handbook', '/manual'], 'permission' => ['dashboard.view', null]], $this->changes($this->audit('navigation_item.updated')[0]));

        $this->as($this->admin)->deleteJson("/api/v1/navigation/custom-items/{$id}")->assertNoContent();
        $this->assertSame(['label' => ['Staff handbook', null], 'icon' => ['IconBook', null], 'route' => ['/manual', null]], $this->changes($this->audit('navigation_item.deleted')[0]));

        $before = AuditLog::count();
        $this->custom($this->link(['route' => '//x']))->assertStatus(422);
        $this->save('system', 0, [])->assertStatus(422);
        $this->as($this->userWith(['navigation.view'], 'nav_view'))->postJson('/api/v1/navigation/profiles', ['name' => 'X'])->assertForbidden();
        $this->assertSame($before, AuditLog::count());
    }
}
