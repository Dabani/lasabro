<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Lasabro\Core\Models\Permission;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Models\User;
use Lasabro\Reports\Services\ReportService;
use Tests\TestCase;

/** The report hub through its API: catalogue, every report's shape, export permission and audit. Run with `php artisan test`. */
class ReportsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ops.seed_admin_password' => 'Test-Password-123!', 'ops.seed_admin_email' => 'admin@example.com']);
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        $u = User::where('email', 'admin@example.com')->firstOrFail();
        Sanctum::actingAs($u);

        return $u;
    }

    public function test_reports_require_authentication(): void
    {
        $this->getJson('/api/v1/reports')->assertUnauthorized();
        $this->getJson('/api/v1/reports/executive')->assertUnauthorized();
        $this->getJson('/api/v1/reports/executive/export')->assertUnauthorized();
    }

    public function test_admin_sees_every_report_in_the_catalogue(): void
    {
        $this->admin();
        $codes = collect($this->getJson('/api/v1/reports')->assertOk()->json('data'))->pluck('code')->all();
        $this->assertEqualsCanonicalizing(array_keys(ReportService::definitions()), $codes);
    }

    public function test_every_report_runs_and_has_the_documented_shape(): void
    {
        $this->admin();
        foreach (array_keys(ReportService::definitions()) as $code) {
            $this->getJson("/api/v1/reports/{$code}?from=2026-01-01&to=2026-06-30")
                ->assertOk()
                ->assertJsonStructure(['data' => [
                    'meta' => ['code', 'title', 'from', 'to', 'timezone', 'method' => ['formula', 'inclusion', 'date_basis', 'sources']],
                    'kpis', 'charts', 'table' => ['columns', 'rows'],
                ]]);
        }
    }

    public function test_unknown_report_is_404_and_bad_dates_are_rejected(): void
    {
        $this->admin();
        $this->getJson('/api/v1/reports/nope')->assertNotFound();
        $this->getJson('/api/v1/reports/executive?from=not-a-date')->assertStatus(422);
    }

    public function test_export_needs_its_own_permission_and_is_audited(): void
    {
        $this->admin();
        $this->get('/api/v1/reports/executive/export?format=csv')->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported']);

        // Remove only the export permission: viewing still works, exporting is refused.
        $role = Role::withoutGlobalScopes()->where('code', 'admin')->firstOrFail();
        $role->permissions()->detach(Permission::where('code', 'report.export')->value('id'));
        $this->getJson('/api/v1/reports/executive')->assertOk();
        $this->getJson('/api/v1/reports/executive/export?format=csv')->assertForbidden();
    }

    public function test_a_report_also_needs_its_module_permission(): void
    {
        $this->admin();
        $role = Role::withoutGlobalScopes()->where('code', 'admin')->firstOrFail();
        $role->permissions()->detach(Permission::where('code', 'audit_log.view')->value('id'));
        $this->getJson('/api/v1/reports/delivery')->assertForbidden();
        $this->getJson('/api/v1/reports/executive')->assertOk();
    }
}
