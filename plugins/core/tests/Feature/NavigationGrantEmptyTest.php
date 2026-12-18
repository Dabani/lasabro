<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lasabro\Core\Models\Permission;
use Tests\TestCase;

/** T-08: on a database without organizations the grant migration does nothing (and does not need the lookups). */
class NavigationGrantEmptyTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_is_a_no_op_without_organizations(): void
    {
        $migration = require base_path('../../../plugins/core/database/migrations/2026_12_20_000003_grant_navigation_permissions.php');
        $migration->up();

        $this->assertSame(0, Permission::where('code', 'like', 'navigation.%')->count());
    }
}
