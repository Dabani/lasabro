<?php

namespace Lasabro\Reports\Services;

use Lasabro\Reports\Contracts\ContributesToExecutiveOverview;
use Lasabro\Reports\Contracts\ReportProvider;

/**
 * The reports available in this installation: every active plugin that owns reports registers a provider here.
 */
class ReportRegistry
{
    /** Known codes keep their historical order in the catalogue; codes added by other plugins follow alphabetically. */
    private const ORDER = ['executive', 'service_desk', 'assets', 'archive', 'compliance', 'training', 'delivery'];

    /** @var array<int, ReportProvider> */
    private array $providers = [];

    public function register(ReportProvider $provider): void
    {
        $this->providers[] = $provider;
    }

    /** @return array<string, array> code => definition (see ReportProvider::definitions()) */
    public function definitions(): array
    {
        $all = [];
        foreach ($this->providers as $provider) {
            $all += $provider->definitions();
        }
        $known = array_values(array_filter(self::ORDER, fn ($c) => isset($all[$c])));
        $rest = array_values(array_diff(array_keys($all), self::ORDER));
        sort($rest);

        return array_replace(array_flip([...$known, ...$rest]), $all);
    }

    public function providerFor(string $code): ?ReportProvider
    {
        foreach ($this->providers as $provider) {
            if (isset($provider->definitions()[$code])) {
                return $provider;
            }
        }

        return null;
    }

    /** @return array<int, ContributesToExecutiveOverview> */
    public function executiveContributors(): array
    {
        return array_values(array_filter($this->providers, fn ($p) => $p instanceof ContributesToExecutiveOverview));
    }
}
