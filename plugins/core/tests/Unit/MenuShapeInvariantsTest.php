<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lasabro\Core\Models\MenuItem;
use Tests\Feature\CopsTestHelpers;
use Tests\TestCase;

/** T-01: the structural rules every seeded menu row already obeys and that later navigation work relies on. */
class MenuShapeInvariantsTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
    }

    public function test_codes_are_unique_and_label_keys_follow_the_code(): void
    {
        $items = MenuItem::all();
        $this->assertNotEmpty($items);
        $this->assertSame($items->count(), $items->pluck('code')->unique()->count());
        foreach ($items as $item) {
            $this->assertSame("menu.{$item->code}", $item->label_key, $item->code);
        }
    }

    public function test_a_row_is_a_link_without_children_or_a_group_with_children(): void
    {
        $items = MenuItem::all();
        $parents = $items->pluck('parent_id')->filter()->flip();
        foreach ($items as $item) {
            if ($item->route) {
                $this->assertFalse($parents->has($item->id), "{$item->code} is routed and has children");
            } else {
                $this->assertTrue($parents->has($item->id), "{$item->code} is a group without children");
            }
        }
    }

    public function test_every_parent_exists_and_depth_is_at_most_three(): void
    {
        $byId = MenuItem::all()->keyBy('id');
        foreach ($byId as $item) {
            $depth = 1;
            for ($node = $item; $node->parent_id !== null && $depth <= 3; $depth++) {
                $this->assertTrue($byId->has($node->parent_id), "{$item->code} has a missing ancestor");
                $node = $byId[$node->parent_id];
            }
            $this->assertLessThanOrEqual(3, $depth, "{$item->code} is deeper than three levels");
        }
    }
}
