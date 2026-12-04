<?php

namespace Lasabro\Reports\Contracts;

use Lasabro\Reports\Support\BuildsReports;

/**
 * Implemented by a report provider that adds indicators to the executive overview. The Reports plugin merges every contribution by its order number, so the overview keeps one stable layout.
 */
interface ContributesToExecutiveOverview
{
    /**
     * Each list is keyed by an order number (the overview sorts ascending):
     *   kpis   => [order => kpi array as built by BuildsReports::kpi()]
     *   risk   => [order => ['key' => kpi key used as the label, 'value' => number]]   (the "attention items" bar chart)
     *   charts => [order => chart definition]
     *
     * @param  array<string, mixed>  $period
     * @return array{kpis?: array<int, array>, risk?: array<int, array>, charts?: array<int, array>}
     */
    public function executiveIndicators(array $period): array;
}
