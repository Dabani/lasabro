<?php

declare(strict_types=1);

namespace Lasabro\Framework\Tests\Unit;

use Lasabro\Framework\Packages\PackageManager;
use Lasabro\Framework\Packages\PluginInstaller;
use Lasabro\Framework\Packages\ProcessResult;
use Lasabro\Framework\Packages\ProcessRunner;
use Lasabro\Framework\Plugin\DeclarationRegistry;
use Lasabro\Framework\Plugin\PluginCache;
use Lasabro\Framework\Plugin\PluginManager;
use Lasabro\Framework\Tests\Support\ArrayManifestSource;
use Lasabro\Framework\Tests\Support\ArrayResourceLedger;
use Lasabro\Framework\Tests\Support\ArrayStateStore;
use Lasabro\Framework\Tests\Support\Fixtures;
use Lasabro\Framework\Tests\Support\RecordingMigrationRunner;
use PHPUnit\Framework\TestCase;

final class ScriptedRunner implements ProcessRunner
{
    /** @var list<list<string>> */
    public array $calls = [];

    /** @param array<string,int> $failOn substring of the command line => exit code */
    public function __construct(private array $failOn = [])
    {
    }

    public function run(array $argv, string $workingDirectory, int $timeoutSeconds): ProcessResult
    {
        $this->calls[] = $argv;
        $line = implode(' ', $argv);
        foreach ($this->failOn as $needle => $code) {
            if (str_contains($line, $needle)) {
                return new ProcessResult($code, "boom: {$needle}");
            }
        }

        return new ProcessResult(0, 'ok');
    }

    /** @return list<string> */
    public function lines(): array
    {
        return array_map(fn ($c) => implode(' ', array_slice($c, $c[0] === PHP_BINARY ? 1 : 0)), $this->calls);
    }
}

class PluginInstallerTest extends TestCase
{
    private function installer(ScriptedRunner $runner, ?array $manifest): PluginInstaller
    {
        $pm = new PackageManager($runner, '/srv/api', '/srv/web', 'cli');

        return new PluginInstaller($pm, fn (string $package) => $manifest);
    }

    private const HR = ['id' => 'Lasabro.Hr', 'frontends' => ['react' => '@lasabro/hr-react']];

    public function test_install_runs_composer_then_fresh_artisan_processes_in_order(): void
    {
        $runner = new ScriptedRunner();
        $report = $this->installer($runner, self::HR)->install('lasabro/hr:^1.0', activate: true, adopt: true, web: true);
        $this->assertTrue($report->ok());
        $this->assertSame([
            'composer require lasabro/hr:^1.0 --no-interaction --no-progress',
            'artisan migrate --force',
            'artisan lasabro:plugin:discover',
            'artisan lasabro:plugin:activate Lasabro.Hr --with-dependencies --adopt',
            'npm install @lasabro/hr-react --no-audit --no-fund',
            'npm run plugins:sync',
        ], $runner->lines());
    }

    public function test_a_failing_step_stops_the_sequence_and_is_reported(): void
    {
        $runner = new ScriptedRunner(['migrate' => 1]);
        $report = $this->installer($runner, self::HR)->install('lasabro/hr', activate: true);
        $this->assertFalse($report->ok());
        $labels = array_column($report->steps(), 'label');
        $this->assertSame('php artisan migrate --force', end($labels));
        $this->assertCount(2, $runner->calls);        // composer require, migrate: nothing after the failure
    }

    public function test_a_package_that_is_not_a_plugin_is_installed_and_nothing_else_is_done(): void
    {
        $runner = new ScriptedRunner();
        $report = $this->installer($runner, null)->install('lasabro/not-a-plugin');
        $this->assertTrue($report->ok());
        $this->assertCount(1, $runner->calls);
        $steps = $report->steps();
        $this->assertStringContainsString('not a LASABRO plugin', $steps[count($steps) - 1]['label']);
    }

    public function test_a_refused_package_name_is_reported_as_a_failed_step_without_running_anything(): void
    {
        $runner = new ScriptedRunner();
        try {
            $this->installer($runner, self::HR)->install('lasabro/hr; rm -rf /');
            $this->fail('accepted');
        } catch (\Lasabro\Framework\Packages\PackageException) {
            $this->assertSame([], $runner->calls);
        }
    }

    public function test_remove_deactivates_uninstalls_then_removes_the_package(): void
    {
        $states = new ArrayStateStore();
        $registry = new DeclarationRegistry();
        $hr = Fixtures::manifest('Lasabro.Hr', [], '1.0.0');
        $hr = new \Lasabro\Framework\Plugin\Manifest('Lasabro.Hr', 'lasabro/hr', '1.0.0', 'Hr', 'domain', 'X\\P', [], [], ['react' => '@lasabro/hr-react'], [], sys_get_temp_dir());
        $plugins = new PluginManager(new ArrayManifestSource([$hr]), $states, new ArrayResourceLedger(), new RecordingMigrationRunner(), $registry, new PluginCache(), sys_get_temp_dir() . '/lasabro-inst-' . bin2hex(random_bytes(4)) . '/c.php');
        $plugins->activate('Lasabro.Hr');
        $runner = new ScriptedRunner();
        $report = $this->installer($runner, self::HR)->remove($plugins, 'Lasabro.Hr', purge: false, web: true);
        $this->assertTrue($report->ok());
        $this->assertArrayNotHasKey('Lasabro.Hr', $states->states);
        $this->assertSame([
            'composer remove lasabro/hr --no-interaction --no-progress',
            'npm uninstall @lasabro/hr-react --no-audit --no-fund',
            'npm run plugins:sync',
            'artisan lasabro:plugin:discover',
        ], $runner->lines());
    }

    public function test_remove_is_refused_while_another_active_plugin_needs_it_and_removes_nothing(): void
    {
        $states = new ArrayStateStore();
        $core = new \Lasabro\Framework\Plugin\Manifest('Lasabro.Hr', 'lasabro/hr', '1.0.0', 'Hr', 'domain', 'X\\P', [], [], [], [], sys_get_temp_dir());
        $dep = new \Lasabro\Framework\Plugin\Manifest('Lasabro.Payroll', 'lasabro/payroll', '1.0.0', 'Payroll', 'domain', 'X\\Q', ['Lasabro.Hr' => '^1.0'], [], [], [], sys_get_temp_dir());
        $plugins = new PluginManager(new ArrayManifestSource([$core, $dep]), $states, new ArrayResourceLedger(), new RecordingMigrationRunner(), new DeclarationRegistry(), new PluginCache(), sys_get_temp_dir() . '/lasabro-inst-' . bin2hex(random_bytes(4)) . '/c.php');
        $plugins->activate('Lasabro.Payroll', withDependencies: true);
        $runner = new ScriptedRunner();
        $report = $this->installer($runner, self::HR)->remove($plugins, 'Lasabro.Hr');
        $this->assertFalse($report->ok());
        $this->assertStringContainsString('required by active Lasabro.Payroll', $report->steps()[0]['label']);
        $this->assertSame([], $runner->calls);
        $this->assertTrue($states->states['Lasabro.Hr']->active);
    }

    public function test_a_listener_hears_every_step_begin_and_end_in_order(): void
    {
        $events = [];
        $report = $this->installer(new ScriptedRunner(), self::HR)->install('lasabro/hr', activate: true, listener: function (array $e) use (&$events) { $events[] = $e['event'] . ' ' . $e['label']; });
        $this->assertTrue($report->ok());
        $this->assertSame('begin composer require lasabro/hr', $events[0]);
        $this->assertSame('end composer require lasabro/hr', $events[1]);
        $this->assertSame('begin php artisan migrate --force', $events[2]);
        $this->assertSame('end Lasabro.Hr installed and activated', end($events));
    }

    public function test_a_failing_step_is_heard_as_failed_and_nothing_follows(): void
    {
        $events = [];
        $this->installer(new ScriptedRunner(['migrate' => 1]), self::HR)->install('lasabro/hr', listener: function (array $e) use (&$events) { $events[] = $e; });
        $last = end($events);
        $this->assertSame('end', $last['event']);
        $this->assertFalse($last['ok']);
        $this->assertSame('boom: migrate', $last['output']);
    }

    public function test_a_listener_that_throws_never_stops_the_operation(): void
    {
        $report = $this->installer(new ScriptedRunner(), self::HR)->install('lasabro/hr', activate: true, listener: function () { throw new \RuntimeException('log store is down'); });
        $this->assertTrue($report->ok());
        $this->assertCount(5, $report->steps());
    }
}
