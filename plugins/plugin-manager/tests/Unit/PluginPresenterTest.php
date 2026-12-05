<?php

namespace Tests\Unit;

use Lasabro\Framework\Contracts\ManifestSource;
use Lasabro\Framework\Contracts\MigrationRunner;
use Lasabro\Framework\Contracts\ResourceLedger;
use Lasabro\Framework\Contracts\StateStore;
use Lasabro\Framework\Plugin\DeclarationRegistry;
use Lasabro\Framework\Plugin\Manifest;
use Lasabro\Framework\Plugin\PluginCache;
use Lasabro\Framework\Plugin\PluginManager;
use Lasabro\Framework\Plugin\PluginState;
use Lasabro\PluginManager\Support\PluginPresenter;
use PHPUnit\Framework\TestCase;

/** The presenter turns engine state into what the screen needs: states, per-requirement status, blocked actions with the reason. */
class PluginPresenterTest extends TestCase
{
    private function manifest(string $id, array $requires = [], string $tier = 'domain'): Manifest
    {
        $slug = strtolower(substr($id, 8));

        return new Manifest($id, "lasabro/{$slug}", '1.0.0', $slug, $tier, "X\\{$slug}", $requires, ['Lasabro.Leave' => 'leave balances'], ['react' => "@lasabro/{$slug}-react"], ['seeders'], sys_get_temp_dir());
    }

    /** @param list<string> $active @param list<string> $inactive */
    private function presenter(array $active, array $inactive = []): PluginPresenter
    {
        $manifests = [];
        foreach ([$this->manifest('Lasabro.PluginManager', ['Lasabro.Core' => '^1.0'], 'platform'), $this->manifest('Lasabro.Hr', ['Lasabro.Core' => '^1.0']), $this->manifest('Lasabro.Payroll', ['Lasabro.Hr' => '^1.0', 'Lasabro.Core' => '^1.0']), $this->manifest('Lasabro.Meetings', ['Lasabro.Core' => '^1.0'])] as $m) {
            $manifests[$m->id] = $m;
        }
        $states = new class ($active, $inactive) implements StateStore {
            public array $s = [];

            public function __construct(array $active, array $inactive)
            {
                foreach ($active as $id) {
                    $this->s[$id] = new PluginState($id, '1.0.0', true, '2026-01-01T00:00:00+00:00', '2026-01-02T00:00:00+00:00');
                }
                foreach ($inactive as $id) {
                    $this->s[$id] = new PluginState($id, '1.0.0', false, '2026-01-01T00:00:00+00:00', null);
                }
            }

            public function all(): array { return $this->s; }
            public function save(PluginState $state): void { $this->s[$state->id] = $state; }
            public function forget(string $pluginId): void { unset($this->s[$pluginId]); }
            public function events(string $pluginId, int $limit = 20): array { return [['action' => 'activated', 'detail' => null, 'at' => '2026-01-02 10:00:00']]; }
            public function event(string $pluginId, string $action, ?string $detail = null): void {}
        };
        $ledger = new class implements ResourceLedger {
            public function record(string $pluginId, string $type, array $codes): void {}
            public function codes(string $pluginId, string $type): array { return $type === 'seeders' ? ['S\\One'] : []; }
            public function clear(string $pluginId): void {}
        };
        $source = new class ($manifests) implements ManifestSource {
            public function __construct(private array $m) {}
            public function manifests(): array { return $this->m; }
        };
        $migrations = new class implements MigrationRunner {
            public function run(Manifest $plugin): void {}
            public function rollback(Manifest $plugin): void {}
        };
        $pm = new PluginManager($source, $states, $ledger, $migrations, new DeclarationRegistry(), new PluginCache(), sys_get_temp_dir() . '/lasabro-pres-' . bin2hex(random_bytes(4)) . '.php', ['Lasabro.Core' => '1.0.0']);

        return new PluginPresenter($pm, $states, $ledger);
    }

    /** @return array<string,array<string,mixed>> */
    private function byId(PluginPresenter $p): array
    {
        $out = [];
        foreach ($p->all() as $row) {
            $out[$row['id']] = $row;
        }

        return $out;
    }

    public function test_states_and_the_provided_platform_row(): void
    {
        $rows = $this->byId($this->presenter(['Lasabro.PluginManager', 'Lasabro.Hr'], ['Lasabro.Payroll']));
        $this->assertSame('provided', $rows['Lasabro.Core']['state']);
        $this->assertSame('active', $rows['Lasabro.Hr']['state']);
        $this->assertSame('inactive', $rows['Lasabro.Payroll']['state']);
        $this->assertSame('not_installed', $rows['Lasabro.Meetings']['state']);
        $this->assertFalse($rows['Lasabro.Core']['can']['deactivate']);
    }

    public function test_each_requirement_carries_its_status_for_the_dependency_notice(): void
    {
        $rows = $this->byId($this->presenter(['Lasabro.PluginManager'], ['Lasabro.Hr', 'Lasabro.Payroll']));
        $req = array_column($rows['Lasabro.Payroll']['requires'], 'status', 'id');
        $this->assertSame('inactive', $req['Lasabro.Hr']);
        $this->assertSame('ok', $req['Lasabro.Core']);
        $this->assertStringContainsString('Lasabro.Payroll requires', $rows['Lasabro.Payroll']['notice']);
        $this->assertSame(['Lasabro.Payroll'], $rows['Lasabro.Hr']['required_by']);
    }

    public function test_activation_is_blocked_with_a_reason_but_offered_together_with_dependencies(): void
    {
        $r = $this->byId($this->presenter(['Lasabro.PluginManager'], ['Lasabro.Hr', 'Lasabro.Payroll']))['Lasabro.Payroll'];
        $this->assertFalse($r['can']['activate']);
        $this->assertStringContainsString('Lasabro.Hr is installed but inactive', $r['blocked']['activate']);
        $this->assertTrue($r['can_activate_with_dependencies']);
    }

    public function test_deactivation_is_blocked_while_dependents_are_active_and_offered_as_cascade(): void
    {
        $r = $this->byId($this->presenter(['Lasabro.PluginManager', 'Lasabro.Hr', 'Lasabro.Payroll']))['Lasabro.Hr'];
        $this->assertFalse($r['can']['deactivate']);
        $this->assertStringContainsString('required by active Lasabro.Payroll', $r['blocked']['deactivate']);
        $this->assertTrue($r['can_deactivate_with_dependents']);
    }

    public function test_uninstall_needs_an_inactive_plugin_nobody_installed_requires(): void
    {
        $rows = $this->byId($this->presenter(['Lasabro.PluginManager'], ['Lasabro.Hr', 'Lasabro.Payroll']));
        $this->assertFalse($rows['Lasabro.Hr']['can']['uninstall']);
        $this->assertStringContainsString('Installed plugins still require it: Lasabro.Payroll', $rows['Lasabro.Hr']['blocked']['uninstall']);
        $this->assertTrue($rows['Lasabro.Payroll']['can']['uninstall']);
    }

    public function test_the_plugin_manager_can_never_be_switched_off_or_removed(): void
    {
        $r = $this->byId($this->presenter(['Lasabro.PluginManager']))['Lasabro.PluginManager'];
        $this->assertTrue($r['protected']);
        $this->assertFalse($r['can']['deactivate']);
        $this->assertFalse($r['can']['uninstall']);
        $this->assertFalse($r['can']['remove']);
        $this->assertStringContainsString('cannot be switched off', $r['blocked']['deactivate']);
    }

    public function test_the_core_and_the_manager_are_protected_and_nothing_else_is(): void
    {
        $this->assertTrue(PluginPresenter::isProtected('Lasabro.Core'));
        $this->assertTrue(PluginPresenter::isProtected('Lasabro.PluginManager'));
        $this->assertFalse(PluginPresenter::isProtected('Lasabro.Hr'));
        $this->assertSame('plugins.core_locked', PluginPresenter::lockKey('Lasabro.Core'));
        $this->assertSame('plugins.self_locked', PluginPresenter::lockKey('Lasabro.PluginManager'));
    }

    public function test_a_plugin_that_is_not_installed_can_be_installed_and_one_that_is_active_cannot_be_removed(): void
    {
        $rows = $this->byId($this->presenter(['Lasabro.PluginManager', 'Lasabro.Hr']));
        $this->assertTrue($rows['Lasabro.Meetings']['can']['install']);
        $this->assertTrue($rows['Lasabro.Meetings']['can']['remove']);
        $this->assertFalse($rows['Lasabro.Hr']['can']['remove']);
    }

    public function test_detail_adds_history_resources_and_dates(): void
    {
        $d = $this->presenter(['Lasabro.PluginManager', 'Lasabro.Hr'])->detail('Lasabro.Hr');
        $this->assertSame('activated', $d['history'][0]['action']);
        $this->assertSame(['S\\One'], $d['resources']['seeders']);
        $this->assertSame('2026-01-02T00:00:00+00:00', $d['activated_at']);
        $this->assertSame(['react' => '@lasabro/hr-react'], $d['frontends']);
    }
}
