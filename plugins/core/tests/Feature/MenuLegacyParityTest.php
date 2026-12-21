<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Lasabro\Core\Models\User;
use Tests\TestCase;

/**
 * T-02: GET /api/v1/menu keeps the membership and parent/child structure it had in LASABRO 1.0.0.
 * Sibling order is asserted only where 1.0.0 defined it (all sort_order values of those siblings differ).
 */
class MenuLegacyParityTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    private const FIXTURE = __DIR__.'/../fixtures/menu-legacy.v1.0.0.json';

    /**
     * Menu items added on purpose after 1.0.0, parent code => child codes. The 1.0.0 fixture is never edited: a new item is listed here,
     * with the bundle that adds it. Anything else that appears, disappears or moves still fails this test.
     * N-09: the Navigation Studio screen.
     */
    private const ADDED_SINCE_1_0_0 = [
        'admin.system' => ['admin.navigation'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
    }

    public function test_the_legacy_menu_has_the_1_0_0_structure(): void
    {
        Sanctum::actingAs(User::where('email', 'admin@example.com')->firstOrFail());
        $tree = $this->getJson('/api/v1/menu')->assertOk()->json('data');

        $actual = [];
        $this->walk($tree, '', $actual);
        $expected = json_decode((string) file_get_contents(self::FIXTURE), true, 512, JSON_THROW_ON_ERROR)['parents'];

        $this->assertEqualsCanonicalizing(array_keys($expected), array_keys($actual), 'The set of parents changed.');
        foreach ($expected as $parent => $spec) {
            $added = self::ADDED_SINCE_1_0_0[$parent] ?? [];
            $this->assertEqualsCanonicalizing(array_merge($spec['children'], $added), $actual[$parent], "Children of '{$parent}' changed.");
            if ($spec['order'] !== null) {
                // the 1.0.0 items keep their 1.0.0 order; the items added since are left out of this comparison
                $this->assertSame($spec['order'], array_values(array_diff($actual[$parent], $added)), "Order under '{$parent}' changed.");
            }
        }
    }

    public function test_every_node_keeps_the_legacy_shape(): void
    {
        Sanctum::actingAs(User::where('email', 'admin@example.com')->firstOrFail());
        $stack = $this->getJson('/api/v1/menu')->assertOk()->json('data');
        $this->assertNotEmpty($stack);
        while ($node = array_pop($stack)) {
            $this->assertSame(['id', 'code', 'label_key', 'label', 'icon', 'route', 'children'], array_keys($node));
            array_push($stack, ...$node['children']);
        }
    }

    /** @param array<string, list<string>> $out parent code ('' for the root) => child codes in response order */
    private function walk(array $nodes, string $parent, array &$out): void
    {
        foreach ($nodes as $node) {
            $out[$parent][] = $node['code'];
            $this->walk($node['children'], $node['code'], $out);
        }
    }
}
