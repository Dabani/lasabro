<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lasabro\Core\Database\Seeders\PermissionSeeder;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Models\NavigationFavorite;
use Lasabro\Core\Models\NavigationProfile;
use Lasabro\Core\Models\NavigationProfileRole;
use Lasabro\Core\Models\NavigationRecent;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Models\User;
use Lasabro\Core\Models\UserNavigationPreference;
use Lasabro\Core\Services\OrganizationContext;
use Tests\TestCase;

/** T-06 to T-08: tenant scoping of the navigation models, and who holds the navigation permissions. */
class NavigationFoundationsTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    private const CODES = ['navigation.view', 'navigation.manage'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
    }

    private function migration(): object
    {
        return require base_path('../../../plugins/core/database/migrations/2026_12_20_000003_grant_navigation_permissions.php');
    }

    /** @return array<string, list<string>> role code => navigation permissions it holds */
    private function holders(): array
    {
        return Role::withoutGlobalScopes()->where('organization_id', $this->org->id)->with('permissions')->get()
            ->mapWithKeys(fn (Role $r) => [$r->code => $r->permissions->pluck('code')->intersect(self::CODES)->sort()->values()->all()])
            ->filter()->all();
    }

    public function test_organization_owned_models_only_see_the_active_organization(): void
    {
        $mine = $this->org;
        $other = Organization::create(array_merge($mine->replicate()->getAttributes(), ['name' => 'Other Organization', 'slug' => 'other']));
        $user = User::where('email', 'admin@example.com')->firstOrFail();
        $item = MenuItem::where('code', 'dashboard')->firstOrFail();
        $role = Role::withoutGlobalScopes()->where('organization_id', $mine->id)->where('code', 'staff')->firstOrFail();

        $context = app(OrganizationContext::class);
        $context->resolveForOrganization($other);
        $theirs = NavigationProfile::create(['code' => 'theirs', 'name' => 'Theirs']);
        $this->assertSame($other->id, $theirs->organization_id);

        $context->resolveForOrganization($mine);
        $profile = NavigationProfile::create(['code' => 'field_staff', 'name' => 'Field staff']);
        NavigationProfileRole::create(['role_id' => $role->id, 'profile_id' => $profile->id]);
        NavigationFavorite::create(['user_id' => $user->id, 'menu_item_id' => $item->id]);
        NavigationRecent::create(['user_id' => $user->id, 'menu_item_id' => $item->id, 'visited_at' => now()]);
        UserNavigationPreference::create(['user_id' => $user->id, 'panel_collapsed' => true]);

        $models = [NavigationProfile::class, NavigationProfileRole::class, NavigationFavorite::class, NavigationRecent::class, UserNavigationPreference::class];
        $this->assertSame(['field_staff'], NavigationProfile::pluck('code')->all());
        $this->assertNull(NavigationProfile::find($theirs->id));
        $this->assertSame(1, $profile->fresh()->version);
        $this->assertSame([$role->id], $profile->roles->pluck('id')->all());
        foreach ($models as $model) {
            $this->assertSame(1, $model::count(), $model);
        }

        $context->resolveForOrganization($other);
        $this->assertSame(['theirs'], NavigationProfile::pluck('code')->all());
        foreach (array_slice($models, 1) as $model) {
            $this->assertSame(0, $model::count(), $model);
        }
    }

    public function test_the_permissions_are_declared_and_only_administrators_hold_them(): void
    {
        foreach (self::CODES as $code) {
            $this->assertArrayHasKey($code, PermissionSeeder::all());
            $this->assertSame('organization', PermissionSeeder::all()[$code][0]);
        }
        $this->assertSame(['admin' => ['navigation.manage', 'navigation.view']], $this->holders());
    }

    public function test_the_grant_migration_upgrades_an_existing_installation_once(): void
    {
        Permission::whereIn('code', self::CODES)->delete();   // role grants cascade
        $this->assertSame([], $this->holders());

        $this->migration()->up();
        $this->migration()->up();

        $this->assertSame(2, Permission::whereIn('code', self::CODES)->count());
        $this->assertSame(['admin' => ['navigation.manage', 'navigation.view']], $this->holders());
    }
}
