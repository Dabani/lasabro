<?php

namespace Lasabro\Reports\Services;

use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Reports\Contracts\ReportProvider;
use Lasabro\Reports\Support\BuildsReports;

/**
 * Executive overview. It owns no data: it merges the indicators that other report providers contribute (ContributesToExecutiveOverview) by order number.
 */
class ExecutiveReportProvider implements ReportProvider
{
    use BuildsReports;

    public function __construct(private OrganizationContext $ctx) {}

    public function definitions(): array
    {
        return ['executive' => ['management', 'IconPresentationAnalytics', ['report.receive'], false]];
    }

    public function build(string $code, array $period): array
    {
        $kpis = $risk = $charts = [];
        foreach (app(ReportRegistry::class)->executiveContributors() as $contributor) {
            $c = $contributor->executiveIndicators($period);
            $kpis += $c['kpis'] ?? [];
            $risk += $c['risk'] ?? [];
            $charts += $c['charts'] ?? [];
        }
        ksort($kpis);
        ksort($risk);
        ksort($charts);
        $kpis = array_values($kpis);
        $risk = array_map(fn (array $r) => ['label' => $this->t('kpi.'.$r['key']), 'value' => $r['value']], array_values($risk));

        $rows = collect($kpis)->map(fn ($k) => [
            'indicator' => $k['label'],
            'value' => $k['value'] === null ? '—' : $k['value'].($k['unit'] ? ' '.$this->unit($k['unit']) : ''),
            'status' => $this->t('status.'.$k['tone']),
        ])->all();

        return [
            'kpis' => $kpis,
            'charts' => [
                ['key' => 'risk', 'type' => 'bar', 'title' => $this->t('chart.attention_items'), 'x' => 'label', 'series' => [['name' => 'value', 'label' => $this->t('col.count'), 'color' => 'orange.6']], 'data' => $risk],
                ...array_values($charts),
            ],
            'table' => $this->table(['indicator', 'value', 'status'], $rows),
        ];
    }
}
