<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Support\Fingerprint\FingerprintCollector;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-47 for bundle N-11-a: Attendance, Leave, Recruitment, Payroll and Trips declare their own navigation and the menu is exactly the one LASABRO 1.0.0 shipped.
 * The reference is the `menu` section of baseline/after-v1.0.0.json.
 */
class N11aNavigationDeclarationTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    private const BASELINE = __DIR__.'/../../../../baseline/after-v1.0.0.json';

    /** Differences from the 1.0.0 menu that this bundle intends: none. */
    private const INTENDED = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
    }

    public static function plugins(): iterable
    {
        yield 'Lasabro.Attendance' => ['Lasabro.Attendance', 'attendance'];
        yield 'Lasabro.Leave' => ['Lasabro.Leave', 'leave'];
        yield 'Lasabro.Recruitment' => ['Lasabro.Recruitment', 'recruitment'];
        yield 'Lasabro.Payroll' => ['Lasabro.Payroll', 'payroll'];
        yield 'Lasabro.Trips' => ['Lasabro.Trips', 'trips'];
    }

    /** @return array<string, string> code => fingerprint line */
    private function lines(array $section): array
    {
        $out = [];
        foreach ($section as $line) {
            $out[explode(' | ', $line, 2)[0]] = $line;
        }

        return $out;
    }

    #[DataProvider('plugins')]
    public function test_the_plugin_declares_its_rows_and_the_menu_matches_1_0_0(string $id, string $dir): void
    {
        $folder = __DIR__.'/../../../'.$dir;
        $manifest = json_decode((string) file_get_contents($folder.'/composer.json'), true, 512, JSON_THROW_ON_ERROR)['extra']['lasabro'];
        $declared = require $folder.'/resources/navigation.php';
        $codes = array_column($declared, 0);

        $this->assertContains('navigation', $manifest['declares']);
        $this->assertNotContains('menu', $manifest['declares']);
        $this->assertFileDoesNotExist($folder.'/resources/menu.php');
        $this->assertNotEmpty($codes);

        $live = $this->lines(app(FingerprintCollector::class)->collect()['sections']['menu']);
        $baseline = $this->lines(json_decode((string) file_get_contents(self::BASELINE), true, 512, JSON_THROW_ON_ERROR)['sections']['menu']);
        foreach ($codes as $code) {
            $this->assertArrayHasKey($code, $live, "{$code} is missing from the seeded menu.");
            $this->assertSame(self::INTENDED[$code] ?? $baseline[$code], $live[$code], "{$code} differs from LASABRO 1.0.0.");
            $this->assertSame($id, MenuItem::where('code', $code)->value('plugin_id'), "{$code} is not owned by {$id}.");
        }
        $this->assertSame([], MenuItem::where('plugin_id', $id)->whereNotIn('code', $codes)->pluck('code')->all(), 'The plugin owns rows it does not declare.');
    }

    /** Seeding writes the rows, activating the plugin afterwards adopts them without changing a thing. */
    #[DataProvider('plugins')]
    public function test_activation_after_seeding_changes_nothing_and_records_the_rows(string $id, string $dir): void
    {
        $menu = fn () => app(FingerprintCollector::class)->collect()['sections']['menu'];
        $before = $menu();
        $codes = array_column(require __DIR__.'/../../../'.$dir.'/resources/navigation.php', 0);

        $this->artisan('lasabro:plugin:activate', ['plugin' => $id, '--adopt' => true, '--with-dependencies' => true])->assertSuccessful();

        $this->assertSame($before, $menu());
        $this->assertSame(count($codes), DB::table('lasabro_plugin_resources')->where('plugin_code', $id)->where('type', 'navigation')->count());
    }
}
