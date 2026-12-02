<?php

declare(strict_types=1);

namespace Lasabro\Framework\Tests\Unit;

use Lasabro\Framework\Packages\PackageException;
use Lasabro\Framework\Packages\PackageManager;
use Lasabro\Framework\Packages\ProcessResult;
use Lasabro\Framework\Packages\ProcessRunner;
use PHPUnit\Framework\TestCase;

final class RecordingRunner implements ProcessRunner
{
    /** @var list<array{argv:list<string>,cwd:string}> */
    public array $calls = [];

    public function run(array $argv, string $workingDirectory, int $timeoutSeconds): ProcessResult
    {
        $this->calls[] = ['argv' => $argv, 'cwd' => $workingDirectory];

        return new ProcessResult(0, 'ok');
    }
}

class PackageManagerTest extends TestCase
{
    private RecordingRunner $runner;

    protected function setUp(): void
    {
        $this->runner = new RecordingRunner();
    }

    private function pm(string $mode = 'cli', bool $thirdParty = false, ?string $web = '/srv/web'): PackageManager
    {
        return new PackageManager($this->runner, '/srv/api', $web, $mode, 'composer', 'npm', ['lasabro', '@lasabro'], $thirdParty);
    }

    public function test_composer_require_is_an_argument_array_run_in_the_api_folder(): void
    {
        $this->pm()->add('composer', 'lasabro/hr:^1.0');
        $this->assertSame(['composer', 'require', 'lasabro/hr:^1.0', '--no-interaction', '--no-progress'], $this->runner->calls[0]['argv']);
        $this->assertSame('/srv/api', $this->runner->calls[0]['cwd']);
    }

    public function test_npm_install_runs_in_the_web_folder_and_dev_adds_the_flag(): void
    {
        $this->pm()->add('npm', '@lasabro/hr-react', dev: true);
        $this->assertSame(['npm', 'install', '@lasabro/hr-react', '--no-audit', '--no-fund', '--save-dev'], $this->runner->calls[0]['argv']);
        $this->assertSame('/srv/web', $this->runner->calls[0]['cwd']);
    }

    public function test_remove_takes_a_bare_name_without_constraint(): void
    {
        $this->pm()->remove('composer', 'lasabro/hr');
        $this->assertSame(['composer', 'remove', 'lasabro/hr', '--no-interaction', '--no-progress'], $this->runner->calls[0]['argv']);
        $this->expectException(PackageException::class);
        $this->pm()->remove('composer', 'lasabro/hr:^1.0');
    }

    public function test_shell_metacharacters_and_malformed_names_are_refused_before_anything_runs(): void
    {
        foreach (['lasabro/hr; rm -rf /', 'lasabro/hr && curl x', '$(whoami)/x', 'lasabro', 'LASABRO/Hr', 'lasabro/hr:^1.0;ls', "lasabro/hr\nx"] as $bad) {
            try {
                $this->pm()->add('composer', $bad);
                $this->fail("accepted: {$bad}");
            } catch (PackageException) {
                $this->addToAssertionCount(1);
            }
        }
        foreach (['@lasabro/hr react', '@lasabro/hr;ls', 'hr@^1;ls', '../../etc', '-g'] as $bad) {
            try {
                $this->pm()->add('npm', $bad);
                $this->fail("accepted: {$bad}");
            } catch (PackageException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame([], $this->runner->calls);
    }

    public function test_only_allowed_vendors_unless_third_party_is_enabled(): void
    {
        try {
            $this->pm()->add('composer', 'evil/package');
            $this->fail('accepted');
        } catch (PackageException $e) {
            $this->assertStringContainsString('not from an allowed vendor', $e->getMessage());
        }
        $this->assertSame([], $this->runner->calls);
        $this->pm('cli', true)->add('composer', 'spatie/laravel-permission:^6.0');
        $this->assertCount(1, $this->runner->calls);
        $this->expectException(PackageException::class);
        $this->pm()->add('npm', 'left-pad');           // unscoped npm packages are never lasabro packages
    }

    public function test_disabled_mode_runs_nothing_at_all(): void
    {
        $pm = $this->pm('disabled');
        foreach ([fn () => $pm->add('composer', 'lasabro/hr'), fn () => $pm->list('composer'), fn () => $pm->audit('npm'), fn () => $pm->artisan(['migrate'])] as $call) {
            try {
                $call();
                $this->fail('ran');
            } catch (PackageException $e) {
                $this->assertStringContainsString('disabled', $e->getMessage());
            }
        }
        $this->assertSame([], $this->runner->calls);
    }

    public function test_npm_needs_a_web_folder_and_unknown_managers_are_refused(): void
    {
        try {
            $this->pm('cli', false, null)->add('npm', '@lasabro/hr-react');
            $this->fail('ran');
        } catch (PackageException $e) {
            $this->assertStringContainsString('LASABRO_WEB_PATH', $e->getMessage());
        }
        $this->expectException(PackageException::class);
        $this->pm()->list('yarn');
    }

    public function test_list_and_audit_use_read_only_commands(): void
    {
        $this->pm()->list('composer');
        $this->pm()->audit('composer');
        $this->pm()->list('npm');
        $this->assertSame(['composer', 'show', '--direct', '--format=json', '--no-interaction'], $this->runner->calls[0]['argv']);
        $this->assertSame(['composer', 'audit', '--format=plain', '--no-interaction'], $this->runner->calls[1]['argv']);
        $this->assertSame(['npm', 'ls', '--depth=0', '--json'], $this->runner->calls[2]['argv']);
    }

    public function test_artisan_runs_in_a_fresh_php_process_in_the_api_folder(): void
    {
        $this->pm()->artisan(['lasabro:plugin:activate', 'Lasabro.Hr']);
        $this->assertSame([PHP_BINARY, 'artisan', 'lasabro:plugin:activate', 'Lasabro.Hr'], $this->runner->calls[0]['argv']);
        $this->assertSame('/srv/api', $this->runner->calls[0]['cwd']);
    }

    public function test_web_sync_runs_the_registry_generator_in_the_web_folder(): void
    {
        $this->pm()->webSync();
        $this->assertSame(['npm', 'run', 'plugins:sync'], $this->runner->calls[0]['argv']);
        $this->assertSame('/srv/web', $this->runner->calls[0]['cwd']);
    }

    public function test_describe_tells_the_screen_what_is_possible(): void
    {
        $d = $this->pm('web')->describe();
        $this->assertSame('web', $d['mode']);
        $this->assertSame(['composer', 'npm'], $d['managers']);
        $this->assertTrue($this->pm('web')->webEnabled());
        $this->assertFalse($this->pm('cli')->webEnabled());
    }
}
