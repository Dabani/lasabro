<?php

namespace Tests\Unit;

use Lasabro\Reports\Contracts\ContributesToExecutiveOverview;
use Lasabro\Reports\Contracts\ReportProvider;
use Lasabro\Reports\Services\ReportRegistry;
use PHPUnit\Framework\TestCase;

/** The registry is plain PHP: it lists what plugins register, in a stable order, and finds who owns a code. */
class ReportRegistryTest extends TestCase
{
    private function provider(array $codes, bool $executive = false): ReportProvider
    {
        $defs = array_fill_keys($codes, ['module', 'Icon', ['report.view'], false]);

        return $executive
            ? new class($defs) implements ReportProvider, ContributesToExecutiveOverview
            {
                public function __construct(private array $defs) {}

                public function definitions(): array { return $this->defs; }

                public function build(string $code, array $period): array { return []; }

                public function executiveIndicators(array $period): array { return []; }
            }
            : new class($defs) implements ReportProvider
            {
                public function __construct(private array $defs) {}

                public function definitions(): array { return $this->defs; }

                public function build(string $code, array $period): array { return []; }
            };
    }

    public function test_known_codes_keep_their_historical_order_whatever_the_registration_order(): void
    {
        $r = new ReportRegistry;
        $r->register($this->provider(['delivery']));
        $r->register($this->provider(['compliance', 'training']));
        $r->register($this->provider(['executive']));
        $r->register($this->provider(['service_desk', 'assets']));

        $this->assertSame(['executive', 'service_desk', 'assets', 'compliance', 'training', 'delivery'], array_keys($r->definitions()));
    }

    public function test_codes_added_by_other_plugins_follow_alphabetically(): void
    {
        $r = new ReportRegistry;
        $r->register($this->provider(['zoo_visits', 'executive']));
        $r->register($this->provider(['attendance']));

        $this->assertSame(['executive', 'attendance', 'zoo_visits'], array_keys($r->definitions()));
    }

    public function test_provider_for_returns_the_owner_or_null(): void
    {
        $r = new ReportRegistry;
        $archive = $this->provider(['archive']);
        $r->register($archive);

        $this->assertSame($archive, $r->providerFor('archive'));
        $this->assertNull($r->providerFor('nope'));
    }

    public function test_only_executive_contributors_are_returned(): void
    {
        $r = new ReportRegistry;
        $plain = $this->provider(['delivery']);
        $contributor = $this->provider(['archive'], true);
        $r->register($plain);
        $r->register($contributor);

        $this->assertSame([$contributor], $r->executiveContributors());
    }

    public function test_an_empty_registry_has_no_reports(): void
    {
        $this->assertSame([], (new ReportRegistry)->definitions());
    }
}
