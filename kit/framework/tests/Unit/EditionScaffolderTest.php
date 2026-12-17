<?php

namespace Lasabro\Framework\Tests\Unit;

use InvalidArgumentException;
use Lasabro\Framework\Support\EditionScaffolder;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class EditionScaffolderTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/lasabro-scaffold-' . bin2hex(random_bytes(4));
        $s = $this->dir . '/starter';
        mkdir($s . '/web/src', 0775, true);
        mkdir($s . '/api/config', 0775, true);
        file_put_contents($s . '/starter.json', json_encode([
            'version' => 1, 'defaults' => ['primary' => '#177306', 'secondary' => '#731706'],
            'skeleton' => ['remove' => ['database/migrations/0001_01_01_000000_create_users_table.php']],
            'api' => ['require' => ['laravel/sanctum' => '^4.0', 'laravel/framework' => '^99']],
            'plugins' => ['default' => ['core'], 'catalogue' => [
                'core' => ['id' => 'Lasabro.Core', 'composer' => 'lasabro/core', 'npm' => '@lasabro/core-react', 'requires' => []],
                'approvals' => ['id' => 'Lasabro.Approvals', 'composer' => 'lasabro/approvals', 'npm' => null, 'requires' => ['core']],
                'hr' => ['id' => 'Lasabro.Hr', 'composer' => 'lasabro/hr', 'npm' => '@lasabro/hr-react', 'requires' => ['core', 'approvals']],
            ]],
        ]));
        file_put_contents($s . '/web/index.html.stub', '<title>{{edition_name}}</title>');
        file_put_contents($s . '/web/_gitignore', "node_modules\n");
        file_put_contents($s . '/web/src/x.tsx', 'style={{ a: 1 }}');
        file_put_contents($s . '/web/package.base.json', json_encode(['name' => '{{package_name}}-web', 'dependencies' => ['@lasabro/ui' => '*', 'react' => '^19.0.0']]));
        file_put_contents($s . '/api/_env.edition', "LASABRO_EDITION={{edition_id}}\n");
        file_put_contents($s . '/api/config/edition.php.stub', "<?php return ['d' => '{{edition_domain}}'];");
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    private function make(): EditionScaffolder
    {
        return new EditionScaffolder($this->dir . '/starter');
    }

    public function test_slugs_and_tokens(): void
    {
        $this->assertSame('sports', EditionScaffolder::slugify('LASABRO Sports'));
        $this->assertSame('kiyovu-sports-club', EditionScaffolder::slugify('Kiyovu Sports Club'));
        $t = $this->make()->tokens('Sports');
        $this->assertSame('LASABRO Sports', $t['edition_name']);
        $this->assertSame('sports.lasabro.test', $t['edition_domain']);
        $this->expectException(InvalidArgumentException::class);
        $this->make()->tokens('Sports', null, 'green');
    }

    public function test_requirements_are_added(): void
    {
        $this->assertSame(['core', 'approvals', 'hr'], $this->make()->resolvePlugins(['hr']));
        $this->expectException(InvalidArgumentException::class);
        $this->make()->resolvePlugins(['nope']);
    }

    public function test_standalone_edition(): void
    {
        $t = $this->dir . '/out';
        $this->make()->scaffold(['name' => 'Sports', 'target' => $t, 'plugins' => ['hr']]);

        $this->assertSame('<title>LASABRO Sports</title>', file_get_contents($t . '/web/index.html'));
        $this->assertFileExists($t . '/web/.gitignore');
        $this->assertFileDoesNotExist($t . '/web/_gitignore');
        $this->assertSame('style={{ a: 1 }}', file_get_contents($t . '/web/src/x.tsx'));
        $this->assertStringContainsString("'sports.lasabro.test'", (string) file_get_contents($t . '/api/config/edition.php'));
        $this->assertStringContainsString('LASABRO_EDITION=sports', (string) file_get_contents($t . '/api/.env.example'));
        $this->assertStringContainsString('LASABRO_EDITION=sports', (string) file_get_contents($t . '/api/.env'));

        $composer = json_decode((string) file_get_contents($t . '/api/composer.json'), true);
        $this->assertSame('^1.0', $composer['require']['lasabro/framework']);
        $this->assertSame('^1.0', $composer['require']['lasabro/approvals']);
        $this->assertArrayNotHasKey('repositories', $composer);
        $web = json_decode((string) file_get_contents($t . '/web/package.json'), true);
        $this->assertSame('lasabro-sports-web', $web['name']);
        $this->assertSame('^1.0.0', $web['dependencies']['@lasabro/hr-react']);
        $this->assertSame('^1.0.0', $web['dependencies']['@lasabro/ui']);
    }

    public function test_monorepo_edition_points_composer_at_the_checkout(): void
    {
        $repo = $this->dir . '/repo';
        $t = $repo . '/editions/sports';
        $this->make()->scaffold(['name' => 'Sports', 'target' => $t, 'mode' => 'monorepo', 'repoRoot' => $repo]);
        $composer = json_decode((string) file_get_contents($t . '/api/composer.json'), true);
        $this->assertSame('@dev', $composer['require']['lasabro/framework']);
        $this->assertSame(['../../../kit/framework', '../../../plugins/*'], array_column($composer['repositories'], 'url'));
        $this->assertSame('*', json_decode((string) file_get_contents($t . '/web/package.json'), true)['dependencies']['@lasabro/ui']);
    }

    public function test_it_refuses_to_overwrite(): void
    {
        $t = $this->dir . '/out';
        $this->make()->scaffold(['name' => 'Sports', 'target' => $t]);
        $this->expectException(RuntimeException::class);
        $this->make()->scaffold(['name' => 'Sports', 'target' => $t]);
    }

    public function test_an_edition_boots_on_a_laravel_skeleton(): void
    {
        $t = $this->dir . '/skel';
        mkdir($t . '/api/database/migrations', 0775, true);
        file_put_contents($t . '/api/database/migrations/0001_01_01_000000_create_users_table.php', '<?php');
        file_put_contents($t . '/api/database/migrations/0001_01_01_000001_create_cache_table.php', '<?php');
        file_put_contents($t . '/api/composer.json', json_encode(['require' => ['php' => '^8.3', 'laravel/framework' => '^13.17']]));
        $this->make()->scaffold(['name' => 'Sports', 'target' => $t, 'force' => true]);

        $this->assertFileDoesNotExist($t . '/api/database/migrations/0001_01_01_000000_create_users_table.php');
        $this->assertFileExists($t . '/api/database/migrations/0001_01_01_000001_create_cache_table.php');
        $composer = json_decode((string) file_get_contents($t . '/api/composer.json'), true);
        $this->assertSame('^4.0', $composer['require']['laravel/sanctum']);
        $this->assertSame('^13.17', $composer['require']['laravel/framework']);
    }

    public function test_a_name_typed_with_its_quotes_is_the_same_name(): void
    {
        $this->assertSame('LASABRO Church', EditionScaffolder::cleanName('  "LASABRO Church"  '));
        $tokens = $this->make()->tokens('"LASABRO Church"');
        $this->assertSame('LASABRO Church', $tokens['edition_name']);
        $this->assertSame('church', $tokens['edition_id']);
    }

    public function test_a_name_that_would_break_the_generated_files_is_refused(): void
    {
        foreach (["Church's", 'A"B', 'Sports & Co', '$HOME', 'a<b>', ''] as $bad) {
            try {
                $this->make()->tokens($bad);
                $this->fail('accepted: ' . $bad);
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
