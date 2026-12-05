<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Lasabro\Core\Database\Seeders\PermissionSeeder;
use Lasabro\Core\Models\User;
use Lasabro\Core\Services\OrganizationContext;
use Tests\TestCase;

/** Every declared permission is a Gate ability that follows the member's roles. Run with `php artisan test`. */
class PermissionGateTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
    }

    private function as(User $user): void
    {
        app(OrganizationContext::class)->resolve($user);
        $this->actingAs($user);
    }

    public function test_the_administrator_is_allowed_every_declared_permission(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->as($admin);
        foreach (array_keys(PermissionSeeder::all()) as $code) {
            $this->assertTrue(Gate::forUser($admin)->allows($code), $code);
        }
    }

    public function test_a_staff_member_is_refused_administration_and_allowed_what_the_role_holds(): void
    {
        $staff = $this->makeUser('staff');
        $this->as($staff);
        $this->assertFalse(Gate::forUser($staff)->allows('role.manage'));
        $this->assertFalse(Gate::forUser($staff)->allows('organization.update'));
        $this->assertSame($staff->can('dashboard.view'), in_array('dashboard.view', app(OrganizationContext::class)->permissions(), true));
    }

    public function test_an_unknown_code_is_refused(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->as($admin);
        $this->assertFalse(Gate::forUser($admin)->allows('nothing.here'));
    }
}
