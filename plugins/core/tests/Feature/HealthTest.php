<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Lasabro\Core\Models\User;
use Tests\TestCase;

/** The public health ping and the authenticated component check. Run with `php artisan test`. */
class HealthTest extends TestCase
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

    public function test_public_health_is_minimal_and_has_security_headers(): void
    {
        $r = $this->getJson('/api/v1/health');
        $r->assertOk()->assertJsonStructure(['status', 'time'])->assertJsonMissing(['checks']);
        $r->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_health_details_require_authentication(): void
    {
        $this->getJson('/api/v1/health/details')->assertUnauthorized();
    }

    public function test_health_details_report_components_without_secrets(): void
    {
        $this->admin();
        $r = $this->getJson('/api/v1/health/details');
        $this->assertContains($r->status(), [200, 503]);   // 503 only if the database were down
        $r->assertJsonStructure(['status', 'checks' => ['database', 'cache', 'storage', 'queue', 'scheduler', 'backup', 'notifications']]);
        $this->assertStringNotContainsString(config('app.key'), $r->getContent());
    }
}
