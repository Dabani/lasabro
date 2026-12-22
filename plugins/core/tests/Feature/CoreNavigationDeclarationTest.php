<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Lasabro\Core\Database\Seeders\NavigationDeclarationSeeder;
use Lasabro\Core\Models\MenuItem;
use Lasabro\Core\Support\Fingerprint\FingerprintCollector;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-47 for bundle N-10: Lasabro.Core declares its own navigation and the menu is exactly the one LASABRO 1.0.0 shipped.
 * The reference is the `menu` section of baseline/after-v1.0.0.json.
 */
class CoreNavigationDeclarationTest extends TestCase
{
    use CopsTestHelpers, RefreshDatabase;

    private const BASELINE = __DIR__.'/../../../../baseline/after-v1.0.0.json';

    /** Differences from the 1.0.0 menu that this bundle intends: none. */
    /** Differences from 1.0.0 that a later bundle makes on purpose (N-12: the five procurement children get distinct orders). */
    private const INTENDED = [
        'procurement.rfqs' => 'procurement.rfqs | parent:procurement | icon:IconScale | route:/rfqs | perm:procurement.manage | order:5 | label:menu.procurement.rfqs | active:1',
    ];

    /** Rows added on purpose after 1.0.0 (N-09: the Navigation Studio screen), now declared by Core: code => fingerprint line. */
    private const ADDED_SINCE_1_0_0 = [
        'admin.navigation' => 'admin.navigation | parent:admin.system | icon:IconLayoutSidebar | route:/admin/navigation | perm:navigation.view | order:8 | label:menu.admin.navigation | active:1',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootCops();
    }

    public static function plugins(): iterable
    {
        yield 'Lasabro.Core' => ['Lasabro.Core', 'core'];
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
            $this->assertSame(self::INTENDED[$code] ?? self::ADDED_SINCE_1_0_0[$code] ?? $baseline[$code], $live[$code], "{$code} differs from LASABRO 1.0.0.");
            $this->assertSame($id, MenuItem::where('code', $code)->value('plugin_id'), "{$code} is not owned by {$id}.");
        }
        $this->assertSame([], MenuItem::where('plugin_id', $id)->whereNotIn('code', $codes)->pluck('code')->all(), 'The plugin owns rows it does not declare.');
    }

    public function test_the_whole_menu_still_equals_1_0_0_plus_the_intended_differences(): void
    {
        $live = $this->lines(app(FingerprintCollector::class)->collect()['sections']['menu']);
        $baseline = $this->lines(json_decode((string) file_get_contents(self::BASELINE), true, 512, JSON_THROW_ON_ERROR)['sections']['menu']);

        // Rows added on purpose after 1.0.0 are checked one by one above; here the 1.0.0 rows must be exactly as they were.
        $live = array_diff_key($live, self::ADDED_SINCE_1_0_0);

        $this->assertSame(array_keys($baseline), array_keys($live));
        $this->assertSame(array_values(array_replace($baseline, self::INTENDED)), array_values($live));
    }

    /** The fresh-install order: seeding writes the rows, and activating the plugin afterwards adopts them without changing a thing. */
    public function test_activation_after_seeding_changes_nothing_and_records_the_rows(): void
    {
        $menu = fn () => app(FingerprintCollector::class)->collect()['sections']['menu'];
        $before = $menu();
        $codes = array_column(require __DIR__.'/../../resources/navigation.php', 0);

        $this->artisan('lasabro:plugin:activate', ['plugin' => 'Lasabro.Core', '--adopt' => true])->assertSuccessful();

        $this->assertSame($before, $menu());
        $this->assertSame(count($codes), DB::table('lasabro_plugin_resources')->where('plugin_code', 'Lasabro.Core')->where('type', 'navigation')->count());
    }

    public function test_the_seeder_can_run_again_without_changing_the_menu(): void
    {
        $menu = fn () => app(FingerprintCollector::class)->collect()['sections']['menu'];
        $before = $menu();
        $owned = MenuItem::whereNotNull('plugin_id')->count();

        $this->seed(NavigationDeclarationSeeder::class);

        $this->assertSame($before, $menu());
        $this->assertSame($owned, MenuItem::whereNotNull('plugin_id')->count());
    }
}
