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
            $this->assertEqualsCanonicalizing($spec['children'], $actual[$parent], "Children of '{$parent}' changed.");
            if ($spec['order'] !== null) {
                $this->assertSame($spec['order'], $actual[$parent], "Order under '{$parent}' changed.");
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
