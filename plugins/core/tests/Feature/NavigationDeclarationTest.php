<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\NavigationProfile;
use Lasabro\Core\Models\NavigationProfileItem;
use Lasabro\Core\Support\Fingerprint\FingerprintCollector;
use Lasabro\Core\Support\Lasabro\DeclarationShape;
use Lasabro\Core\Support\Lasabro\NavigationDeclarationHandler;
use Lasabro\Framework\Plugin\DeclarationRegistry;
use Lasabro\Framework\Plugin\Manifest;
use Lasabro\Framework\Plugin\PluginException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-15 to T-18: the resources/navigation.php contract and its handler. */
class NavigationDeclarationTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    private const TREE = [
        // children first on purpose: the handler orders them
        ['d.group.page', 'd.group', 'IconStar', '/d/page', 'dashboard.view', 1, 'menu.d.group.page_description'],
        ['d.group', 'd', 'IconStar', null, null, 2],
        ['d', null, 'IconStar', null, null, 50],
        ['d.home', 'd', 'IconHome', '/d', null, 1],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
    }

    private function plugin(string $id = 'Acme.Demo'): Manifest
    {
        return new Manifest($id, 'acme/demo', '1.0.0', 'Demo', 'domain', 'Acme\\Demo\\DemoServiceProvider', [], [], [], ['navigation'], __DIR__);
    }

    private function handler(): NavigationDeclarationHandler
    {
        return new NavigationDeclarationHandler;
    }

    private function snapshot(): array
    {
        return MenuItem::where('code', 'like', 'd%')->where('plugin_id', 'Acme.Demo')->orderBy('code')->get()->map->getAttributes()->all();
    }

    public function test_the_handler_is_registered_and_a_valid_file_is_accepted(): void
    {
        $this->assertInstanceOf(NavigationDeclarationHandler::class, app(DeclarationRegistry::class)->get('navigation'));
        DeclarationShape::navigation('Acme.Demo', self::TREE);
        $this->assertSame(0, MenuItem::where('code', 'like', 'd.%')->count(), 'Checking writes nothing.');
    }

    public static function refused(): iterable
    {
        $row = ['x', null, 'IconStar', '/x', null, 1];
        $with = fn (int $at, mixed $value) => [array_replace($row, [$at => $value])];
        yield 'named keys' => [[['code' => 'x', 'parent' => null, 'icon' => 'IconStar', 'route' => '/x', 'permission' => null, 'sort' => 1]], 'must be a list'];
        yield 'five elements' => [[array_slice($row, 0, 5)], 'must be a list'];
        yield 'bad code' => [$with(0, 'X y'), 'invalid code'];
        yield 'bad icon' => [$with(2, 'star'), 'invalid icon'];
        yield 'protocol relative route' => [$with(3, '//x'), 'invalid route'];
        yield 'unknown permission' => [$with(4, 'no.such'), 'unknown permission no.such'];
        yield 'sort as text' => [$with(5, '1'), 'sort order'];
        yield 'long description key' => [[[...$row, str_repeat('a', 161)]], 'description key'];
        yield 'duplicate code' => [[$row, $row], 'entry 2 of resources/navigation.php repeats'];
        yield 'unknown parent' => [$with(1, 'nowhere'), 'unknown parent'];
        yield 'link with children' => [[$row, ['x.y', 'x', 'IconStar', '/y', null, 1]], 'under the link x'];
        yield 'under an existing link' => [$with(1, 'dashboard'), 'under the link dashboard'];
        yield 'loop' => [[['a', 'b', 'IconStar', null, null, 1], ['b', 'a', 'IconStar', null, null, 1]], 'loop'];
        yield 'depth four' => [[
            ['a', null, 'IconStar', null, null, 1], ['a.b', 'a', 'IconStar', null, null, 1],
            ['a.b.c', 'a.b', 'IconStar', null, null, 1], ['a.b.c.d', 'a.b.c', 'IconStar', '/d', null, 1],
        ], 'below level 3'];
    }

    #[DataProvider('refused')]
    public function test_a_bad_file_is_refused_and_nothing_is_written(array $rows, string $message): void
    {
        $before = MenuItem::count();
        try {
            $this->handler()->sync($this->plugin(), $rows);
            $this->fail('Accepted.');
        } catch (PluginException $e) {
            $this->assertStringStartsWith('Acme.Demo: entry ', $e->getMessage());
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame($before, MenuItem::count());
    }

    public function test_sync_is_idempotent_and_writes_parents_first(): void
    {
        $codes = $this->handler()->sync($this->plugin(), self::TREE);
        $this->assertSame(['d', 'd.group', 'd.home', 'd.group.page'], $codes);
        $first = $this->snapshot();
        $this->assertSame($codes, $this->handler()->sync($this->plugin(), self::TREE));
        $this->assertSame($first, $this->snapshot());

        $page = MenuItem::where('code', 'd.group.page')->firstOrFail();
        $this->assertSame(['menu.d.group.page', 'menu.d.group.page_description', 'Acme.Demo'], [$page->label_key, $page->description_key, $page->plugin_id]);
        $this->assertSame('dashboard.view', $page->permission->code);
    }

    public function test_a_seeder_row_is_adopted_and_owned_rows_are_protected(): void
    {
        $legacy = MenuItem::create(['code' => 'd', 'label_key' => 'old', 'label' => 'Old', 'icon' => 'IconX', 'route' => '/old', 'sort_order' => 3, 'is_active' => false]);
        $this->handler()->sync($this->plugin(), self::TREE);
        $adopted = $legacy->fresh();
        $this->assertSame(['Acme.Demo', 'menu.d', null, null, 50, true], [$adopted->plugin_id, $adopted->label_key, $adopted->label, $adopted->route, (int) $adopted->sort_order, $adopted->is_active]);

        $row = ['d.home', 'd', 'IconHome', '/other', null, 1];
        try {
            $this->handler()->sync($this->plugin('Acme.Other'), [$row]);
            $this->fail('Accepted.');
        } catch (PluginException $e) {
            $this->assertSame('Acme.Other: menu code d.home belongs to Acme.Demo', $e->getMessage());
        }
        MenuItem::create(['code' => 'mine', 'label_key' => 'menu.mine', 'is_custom' => true, 'organization_id' => $this->org->id, 'route' => '/mine']);
        $this->expectExceptionMessage('menu code mine belongs to a custom item');
        $this->handler()->sync($this->plugin(), [['mine', null, 'IconStar', '/mine', null, 1]]);
    }

    public function test_deactivation_hides_and_removal_keeps_what_others_placed_underneath(): void
    {
        $codes = $this->handler()->sync($this->plugin(), self::TREE);
        $this->handler()->setActive($this->plugin(), false, $codes);
        $this->assertSame(0, MenuItem::whereIn('code', $codes)->where('is_active', true)->count());
        $this->handler()->setActive($this->plugin('Acme.Other'), true, $codes);
        $this->assertSame(0, MenuItem::whereIn('code', $codes)->where('is_active', true)->count(), 'Only the owner can switch rows on.');
        $this->handler()->setActive($this->plugin(), true, $codes);

        $group = MenuItem::where('code', 'd.group')->firstOrFail();
        $custom = MenuItem::create(['code' => 'custom.a', 'label_key' => 'menu.custom.a', 'label' => 'A', 'route' => '/a', 'is_custom' => true, 'organization_id' => $this->org->id, 'parent_id' => $group->id]);
        $foreign = MenuItem::create(['code' => 'd.theirs', 'label_key' => 'menu.d.theirs', 'route' => '/theirs', 'parent_id' => $group->id]);
        $profile = NavigationProfile::create(['organization_id' => $this->org->id, 'code' => 'p', 'name' => 'P']);
        NavigationProfileItem::create(['profile_id' => $profile->id, 'menu_item_id' => $group->id, 'is_hidden' => true]);

        $this->handler()->remove($this->plugin(), $codes);

        $this->assertSame(0, MenuItem::whereIn('code', $codes)->count());
        $this->assertNull($custom->fresh()->parent_id);
        $this->assertNull($foreign->fresh()->parent_id);
        $this->assertSame(0, NavigationProfileItem::count());
    }

    /** T-18: declaring the whole shipped menu over the seeded rows changes nothing the fingerprint sees. */
    public function test_declaring_the_shipped_menu_leaves_the_fingerprint_unchanged(): void
    {
        $menu = fn () => app(FingerprintCollector::class)->collect()['sections']['menu'];
        // Seeding writes the rows through the plugins' own declarations, so they are owned. Release them to get the rows of an
        // installation that predates the declarations, which is the situation this test is about.
        MenuItem::query()->update(['plugin_id' => null]);
        $before = $menu();
        $rows = MenuItem::with('permission')->get()->keyBy('id');
        $tuples = $rows->map(fn (MenuItem $i) => [$i->code, $i->parent_id ? $rows[$i->parent_id]->code : null, $i->icon, $i->route, $i->permission?->code, (int) $i->sort_order])->values()->all();

        $this->handler()->sync($this->plugin(), $tuples);

        $this->assertSame($before, $menu());
        $this->assertSame(count($tuples), MenuItem::where('plugin_id', 'Acme.Demo')->count());
    }
}
