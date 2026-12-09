<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Lasabro\Framework\Packages\PackageManager;
use Lasabro\Framework\Packages\PluginInstaller;
use Lasabro\Framework\Packages\ProcessResult;
use Lasabro\Framework\Packages\ProcessRunner;
use Lasabro\PluginManager\Models\PluginOperation;
use Tests\TestCase;

/**
 * Installing and removing packages from the screen: queued, followed through a log, one at a time, rate limited, audited.
 * The tests use the `sync` queue (the job runs at once) and a runner that only records the commands: nothing is installed.
 * Run with `php artisan test`.
 */
class PluginOperationsTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    private $runner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
        $this->runner = new class implements ProcessRunner
        {
            public array $calls = [];

            public array $failOn = [];

            public function run(array $argv, string $workingDirectory, int $timeoutSeconds): ProcessResult
            {
                $this->calls[] = implode(' ', $argv);
                foreach ($this->failOn as $needle) {
                    if (str_contains(implode(' ', $argv), $needle)) {
                        return new ProcessResult(1, "boom: {$needle}");
                    }
                }

                return new ProcessResult(0, 'ok');
            }
        };
        config(['lasabro.packages' => ['mode' => 'web', 'allowed_vendors' => ['lasabro', '@lasabro'], 'allow_third_party' => false, 'timeout' => 30, 'web_path' => '../web']]);
        $this->app->instance(ProcessRunner::class, $this->runner);
        $this->app->forgetInstance(PackageManager::class);
        $this->app->forgetInstance(PluginInstaller::class);
    }

    private function install(string $package = 'lasabro/hr:^1.0')
    {
        return $this->postJson('/api/v1/plugins/packages/install', ['package' => $package]);
    }

    public function test_an_install_is_accepted_runs_and_its_log_can_be_followed(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $res = $this->install()->assertStatus(202)->assertJsonPath('data.kind', 'install')->assertJsonPath('data.subject', 'lasabro/hr:^1.0');
        $id = $res->json('data.id');

        $all = $this->getJson("/api/v1/plugins/operations/{$id}")->assertOk()->assertJsonPath('data.status', 'succeeded')->assertJsonPath('data.finished', true);
        $lines = $all->json('data.lines');
        $this->assertContains('▶ composer require lasabro/hr:^1.0', $lines);
        $this->assertContains('✔ composer require lasabro/hr:^1.0', $lines);
        $this->assertSame('Finished: ok', end($lines));
        $this->assertStringContainsString('composer require lasabro/hr:^1.0', $this->runner->calls[0]);

        // the screen asks again with the number of lines it already has and gets only the new ones
        $this->getJson("/api/v1/plugins/operations/{$id}?after=2")->assertOk()->assertJsonPath('data.line_count', count($lines))->assertJsonCount(count($lines) - 2, 'data.lines');
    }

    public function test_a_failing_step_ends_the_operation_as_failed_and_says_why(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->runner->failOn = ['composer require'];
        $id = $this->install()->assertStatus(202)->json('data.id');
        $op = $this->getJson("/api/v1/plugins/operations/{$id}")->assertOk()->assertJsonPath('data.status', 'failed')->json('data');
        $this->assertContains('✘ composer require lasabro/hr:^1.0', $op['lines']);
        $this->assertContains('    boom: composer require', $op['lines']);
        $this->assertSame('Finished with errors', end($op['lines']));
    }

    public function test_only_one_operation_runs_at_a_time(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        PluginOperation::create(['kind' => 'install', 'subject' => 'lasabro/leave', 'status' => PluginOperation::RUNNING]);
        $this->install()->assertStatus(409)->assertJsonFragment(['message' => __('plugins.operation_running')]);
        $this->assertSame([], $this->runner->calls);
    }

    public function test_an_operation_that_never_finished_is_closed_after_two_hours_and_does_not_block(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $old = PluginOperation::create(['kind' => 'install', 'subject' => 'lasabro/leave', 'status' => PluginOperation::RUNNING]);
        $old->forceFill(['created_at' => now()->subHours(3)])->save();
        $this->install()->assertStatus(202);
        $this->assertSame(PluginOperation::FAILED, $old->fresh()->status);
        $this->assertStringContainsString('abandoned', (string) $old->fresh()->log);
    }

    public function test_starting_an_operation_needs_the_install_permission(): void
    {
        Sanctum::actingAs($this->makeUser('staff'));
        $this->install()->assertForbidden();
        $this->getJson('/api/v1/plugins/operations')->assertForbidden();
        $this->assertSame(0, PluginOperation::count());
    }

    public function test_the_request_is_audited_with_the_person_and_the_operation(): void
    {
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);
        $id = $this->install()->assertStatus(202)->json('data.id');
        $this->assertDatabaseHas('audit_logs', ['action' => 'plugin.package_requested', 'user_id' => $admin->id]);
        $this->assertSame($admin->id, PluginOperation::findOrFail($id)->user_id);
    }

    public function test_the_list_shows_recent_operations_newest_first(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $first = $this->install('lasabro/hr')->json('data.id');
        $second = $this->install('lasabro/leave')->json('data.id');
        $this->getJson('/api/v1/plugins/operations')->assertOk()->assertJsonPath('data.0.id', $second)->assertJsonPath('data.1.id', $first);
    }

    public function test_starting_operations_is_limited_to_six_a_minute(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        for ($i = 0; $i < 6; $i++) {
            $this->install('lasabro/p' . $i)->assertStatus(202);
        }
        $this->install('lasabro/p7')->assertStatus(429);
    }

    public function test_the_dependency_audit_is_queued_too_and_its_output_goes_to_the_log(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $id = $this->postJson('/api/v1/plugins/packages/audit', ['manager' => 'composer'])->assertStatus(202)->assertJsonPath('data.kind', 'audit')->json('data.id');
        $op = $this->getJson("/api/v1/plugins/operations/{$id}")->assertOk()->assertJsonPath('data.status', 'succeeded')->json('data');
        $this->assertContains('▶ composer audit', $op['lines']);
        $this->assertContains('✔ no known vulnerability', $op['lines']);
        $this->assertStringContainsString('composer audit', $this->runner->calls[0]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plugin.package_audit_requested']);
    }

    public function test_an_audit_that_reports_problems_ends_as_failed(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->runner->failOn = ['audit'];
        $id = $this->postJson('/api/v1/plugins/packages/audit', ['manager' => 'npm'])->assertStatus(202)->json('data.id');
        $op = $this->getJson("/api/v1/plugins/operations/{$id}")->assertOk()->assertJsonPath('data.status', 'failed')->json('data');
        $this->assertContains('✘ the audit reported problems', $op['lines']);
    }

    public function test_a_removal_that_deletes_data_still_needs_the_plugin_id_typed(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson('/api/v1/plugins/Lasabro.Hr/remove', ['purge' => true])->assertStatus(422);
        $this->assertSame(0, PluginOperation::count());
    }

    public function test_a_package_that_is_not_allowed_is_refused_before_anything_is_queued(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->install('evil/package; rm -rf /')->assertStatus(202);   // accepted as an operation, refused by the package manager as a failed step
        $op = PluginOperation::firstOrFail();
        $this->assertSame(PluginOperation::FAILED, $op->status);
        $this->assertSame([], $this->runner->calls);
    }
}
