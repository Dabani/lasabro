<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Lasabro\Framework\Contracts\ManifestSource;
use Lasabro\Framework\Plugin\PluginManager;
use Tests\TestCase;

/** The Plugin Manager API with the fixture plugin of tests/fixtures/plugins/demo. Not executed where it was written: run `php artisan test`. */
class PluginManagerApiTest extends TestCase
{
    use RefreshDatabase, CopsTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        require_once base_path('tests/fixtures/plugins/demo/src/DemoServiceProvider.php');
        config(['lasabro.plugin_paths' => [base_path('tests/fixtures/plugins')], 'lasabro.cache_path' => sys_get_temp_dir() . '/lasabro-pmapi-' . bin2hex(random_bytes(4)) . '/lasabro.php']);
        $this->app->forgetInstance(ManifestSource::class);
        $this->app->forgetInstance(PluginManager::class);
        $this->bootCops();
    }

    public function test_the_core_cannot_be_switched_off_uninstalled_or_removed(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        foreach (['deactivate', 'uninstall', 'remove'] as $action) {
            $this->postJson("/api/v1/plugins/Lasabro.Core/{$action}")->assertStatus(422)->assertJsonFragment(['message' => __('plugins.core_locked')]);
        }
    }

    public function test_only_people_with_the_permission_can_see_the_plugins(): void
    {
        Sanctum::actingAs($this->makeUser('staff'));
        $this->getJson('/api/v1/plugins')->assertForbidden();
        Sanctum::actingAs($this->makeUser('admin'));
        $this->getJson('/api/v1/plugins')->assertOk()->assertJsonPath('meta.packages.mode', 'cli');
    }

    public function test_the_list_shows_the_core_the_manager_and_the_fixture_plugin(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $rows = collect($this->getJson('/api/v1/plugins')->assertOk()->json('data'))->keyBy('id');
        $this->assertSame('not_installed', $rows['Lasabro.Core']['state']);   // a real plugin now; the test database has not adopted it
        $this->assertTrue($rows['Lasabro.Core']['protected']);
        $this->assertFalse($rows['Lasabro.Core']['can']['uninstall']);
        $this->assertSame('not_installed', $rows['Lasabro.Demo']['state']);
        $this->assertTrue($rows['Lasabro.PluginManager']['protected']);
    }

    public function test_activate_and_deactivate_change_state_and_are_audited(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson('/api/v1/plugins/Lasabro.Demo/activate', ['adopt' => true])->assertOk()->assertJsonPath('data.state', 'active');
        $this->assertDatabaseHas('lasabro_plugins', ['code' => 'Lasabro.Demo', 'is_active' => 1]);
        $this->getJson('/api/v1/plugins/Lasabro.Demo')->assertOk()->assertJsonPath('data.history.0.action', 'activated');
        $this->postJson('/api/v1/plugins/Lasabro.Demo/deactivate')->assertOk()->assertJsonPath('data.state', 'inactive');
        $this->assertDatabaseHas('audit_logs', ['action' => 'plugin.activated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plugin.deactivated']);
    }

    public function test_the_manager_cannot_switch_itself_off_and_purging_needs_the_id_typed(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson('/api/v1/plugins/Lasabro.PluginManager/deactivate')->assertStatus(422);
        $this->postJson('/api/v1/plugins/Lasabro.Demo/install')->assertOk();
        $this->postJson('/api/v1/plugins/Lasabro.Demo/uninstall', ['purge' => true])->assertStatus(422);
        $this->postJson('/api/v1/plugins/Lasabro.Demo/uninstall', ['purge' => true, 'confirm' => 'Lasabro.Demo'])->assertOk();
        $this->assertDatabaseMissing('lasabro_plugins', ['code' => 'Lasabro.Demo']);
    }

    public function test_package_operations_are_refused_unless_the_server_allows_them_and_tell_which_command_to_run(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson('/api/v1/plugins/packages/install', ['package' => 'lasabro/hr'])
            ->assertForbidden()
            ->assertJsonPath('error.message', fn ($m) => str_contains($m, 'php artisan lasabro:plugin:require lasabro/hr'));
    }

    public function test_an_unknown_plugin_is_a_clear_refusal(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson('/api/v1/plugins/Lasabro.Nope/activate')->assertStatus(422)->assertJsonPath('error.message', fn ($m) => str_contains($m, 'Unknown plugin'));
    }
}
