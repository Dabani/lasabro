<?php

namespace Lasabro\ServiceDesk\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Lasabro\Core\Models\User;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Reports\Contracts\ContributesToExecutiveOverview;
use Lasabro\Reports\Contracts\ReportProvider;
use Lasabro\Reports\Services\ReportService;
use Lasabro\Reports\Support\BuildsReports;
use Lasabro\ServiceDesk\Models\Asset;
use Lasabro\ServiceDesk\Models\CaseComment;
use Lasabro\ServiceDesk\Models\EquipmentMovement;
use Lasabro\ServiceDesk\Models\SupportCase;

/**
 * Service desk and asset reports, and their share of the executive overview.
 */
class ServiceDeskReportProvider implements ReportProvider, ContributesToExecutiveOverview
{
    use BuildsReports;

    public function __construct(private OrganizationContext $ctx) {}

    public function definitions(): array
    {
        return [
            'service_desk' => ['service_desk', 'IconHeadset', ['case.view_all'], false],
            'assets' => ['it', 'IconDeviceLaptop', ['asset.view'], true],
        ];
    }

    public function build(string $code, array $period): array
    {
        return match ($code) {
            'service_desk' => $this->serviceDesk($period),
            'assets' => $this->assets($period),
            default => abort(404),
        };
    }

    public function executiveIndicators(array $period): array
    {
        $open = SupportCase::whereHas('status', fn ($q) => $q->whereNotIn('code', ['resolved', 'closed', 'cancelled']));
        $openCases = (clone $open)->count();
        $overdueCases = (clone $open)->whereNotNull('due_at')->where('due_at', '<', now())->count();
        $equipOverdue = $this->overdueEquipment($period);
        $lostAssets = Asset::whereHas('status', fn ($q) => $q->whereIn('code', ['lost', 'stolen']))->count();
        [$trend] = $this->caseTrend($period);

        return [
            'kpis' => [
                10 => $this->kpi('open_cases', $openCases),
                20 => $this->kpi('overdue_cases', $overdueCases, null, $this->tone($overdueCases)),
                30 => $this->kpi('equipment_overdue', $equipOverdue, null, $this->tone($equipOverdue)),
                80 => $this->kpi('lost_assets', $lostAssets, null, $this->tone($lostAssets, 1, 3)),
            ],
            'risk' => [10 => ['key' => 'overdue_cases', 'value' => $overdueCases], 20 => ['key' => 'equipment_overdue', 'value' => $equipOverdue]],
            'charts' => [10 => $trend],
        ];
    }

    private function serviceDesk(array $p): array
    {
        $created = SupportCase::whereBetween('created_at', [$p['fromDb'], $p['toDb']])->limit(ReportService::ROW_CAP)
            ->get(['id', 'type_id', 'priority_id', 'requester_id', 'created_at', 'due_at', 'resolved_at']);
        $resolved = SupportCase::whereBetween('resolved_at', [$p['fromDb'], $p['toDb']])->limit(ReportService::ROW_CAP)->get(['id', 'created_at', 'due_at', 'resolved_at']);
        $openQ = SupportCase::whereHas('status', fn ($q) => $q->whereNotIn('code', ['resolved', 'closed', 'cancelled']));
        $overdue = (clone $openQ)->whereNotNull('due_at')->where('due_at', '<', now())->count();

        // First response = first public comment written by someone other than the requester.
        $first = [];
        if ($created->isNotEmpty()) {
            $byCase = $created->keyBy('id');
            CaseComment::whereIn('case_id', $byCase->keys())->where('is_internal', false)->orderBy('created_at')->get(['case_id', 'user_id', 'created_at'])
                ->each(function ($c) use (&$first, $byCase) {
                    if (isset($first[$c->case_id]) || $c->user_id === $byCase[$c->case_id]->requester_id) {
                        return;
                    }
                    $first[$c->case_id] = max(0, $byCase[$c->case_id]->created_at->diffInMinutes($c->created_at)) / 60;
                });
        }
        $medianFirst = $this->median(array_values($first));
        $avgRes = $resolved->isEmpty() ? null : round($resolved->avg(fn ($c) => max(0, $c->created_at->diffInMinutes($c->resolved_at)) / 60), 1);
        $withDue = $resolved->filter(fn ($c) => $c->due_at);
        $sla = $withDue->isEmpty() ? null : round(100 * $withDue->filter(fn ($c) => $c->resolved_at->lte($c->due_at))->count() / $withDue->count(), 1);

        $map = $this->lookupMap($created->pluck('type_id')->merge($created->pluck('priority_id')));
        $byType = $created->groupBy('type_id')->map(fn ($g, $id) => ['name' => $map[$id]['label'] ?? '—', 'value' => $g->count(), 'color' => $this->color($map[$id]['color'] ?? null)])->values()->all();
        $byPriority = $created->groupBy('priority_id')->map(fn ($g, $id) => ['label' => $map[$id]['label'] ?? '—', 'sort' => $map[$id]['sort'] ?? 0, 'value' => $g->count()])
            ->sortBy('sort')->values()->map(fn ($r) => Arr::except($r, 'sort'))->all();

        $load = (clone $openQ)->whereNotNull('assignee_id')->selectRaw('assignee_id, count(*) as c')->groupBy('assignee_id')->orderByDesc('c')->limit(10)->pluck('c', 'assignee_id');
        $names = User::whereIn('id', $load->keys())->pluck('name', 'id');
        $workload = $load->map(fn ($c, $id) => ['label' => $names[$id] ?? '—', 'value' => (int) $c])->values()->all();

        [$trend, $rows] = $this->caseTrend($p, $created, $resolved);

        return [
            'kpis' => [
                $this->kpi('opened', $created->count()),
                $this->kpi('resolved', $resolved->count()),
                $this->kpi('first_response_median', $medianFirst, 'hours'),
                $this->kpi('resolution_avg', $avgRes, 'hours'),
                $this->kpi('sla_met', $sla, 'percent', $sla === null ? null : ($sla >= 90 ? 'good' : ($sla >= 75 ? 'warn' : 'bad'))),
                $this->kpi('overdue_cases', $overdue, null, $overdue ? 'warn' : 'good'),
            ],
            'charts' => [
                $trend,
                ['key' => 'by_type', 'type' => 'donut', 'title' => $this->t('chart.by_type'), 'data' => $byType],
                ['key' => 'by_priority', 'type' => 'bar', 'title' => $this->t('chart.by_priority'), 'x' => 'label', 'series' => [['name' => 'value', 'label' => $this->t('col.count'), 'color' => 'brand.6']], 'data' => $byPriority],
                ['key' => 'workload', 'type' => 'bar', 'title' => $this->t('chart.workload'), 'x' => 'label', 'series' => [['name' => 'value', 'label' => $this->t('col.open'), 'color' => 'secondary.6']], 'data' => $workload],
            ],
            'table' => $this->table(['period', 'opened', 'resolved'], $rows),
        ];
    }

    /** @return array{0: array, 1: array} chart definition and table rows */
    private function caseTrend(array $p, ?Collection $created = null, ?Collection $resolved = null): array
    {
        $created ??= SupportCase::whereBetween('created_at', [$p['fromDb'], $p['toDb']])->limit(ReportService::ROW_CAP)->get(['created_at']);
        $resolved ??= SupportCase::whereBetween('resolved_at', [$p['fromDb'], $p['toDb']])->limit(ReportService::ROW_CAP)->get(['resolved_at']);
        $b = $this->buckets($p);
        $o = $this->countByBucket($created->pluck('created_at'), $b, $p);
        $r = $this->countByBucket($resolved->pluck('resolved_at'), $b, $p);
        $data = $rows = [];
        foreach ($b['keys'] as $k) {
            $label = $b['labels'][$k];
            $data[] = ['label' => $label, 'opened' => $o[$k], 'resolved' => $r[$k]];
            $rows[] = ['period' => $label, 'opened' => $o[$k], 'resolved' => $r[$k]];
        }

        return [[
            'key' => 'trend', 'type' => 'line', 'title' => $this->t('chart.opened_vs_resolved'), 'x' => 'label',
            'series' => [['name' => 'opened', 'label' => $this->t('col.opened'), 'color' => 'brand.6'], ['name' => 'resolved', 'label' => $this->t('col.resolved'), 'color' => 'secondary.6']],
            'data' => $data,
        ], $rows];
    }

    private function assets(array $p): array
    {
        $assets = Asset::limit(ReportService::ROW_CAP)->get(['id', 'asset_tag', 'name', 'type_id', 'status_id', 'purchase_date', 'purchase_cost', 'warranty_expires_on']);
        $map = $this->lookupMap($assets->pluck('type_id')->merge($assets->pluck('status_id')));
        $active = $assets->filter(fn ($a) => ($map[$a->status_id]['code'] ?? '') !== 'retired');
        $today = $p['today']->toDateString();
        $in90 = $p['today']->addDays(90)->toDateString();
        $expiring = $active->filter(fn ($a) => $a->warranty_expires_on && $a->warranty_expires_on->toDateString() >= $today && $a->warranty_expires_on->toDateString() <= $in90)
            ->sortBy(fn ($a) => $a->warranty_expires_on->toDateString());
        $expired = $active->filter(fn ($a) => $a->warranty_expires_on && $a->warranty_expires_on->toDateString() < $today)->count();
        $cost = round((float) $active->sum(fn ($a) => (float) $a->purchase_cost), 2);
        $currency = $this->ctx->organization()?->currency?->code;

        $byStatus = $assets->groupBy('status_id')->map(fn ($g, $id) => ['name' => $map[$id]['label'] ?? '—', 'value' => $g->count(), 'color' => $this->color($map[$id]['color'] ?? null)])->values()->all();
        $byType = $active->groupBy('type_id')->map(fn ($g, $id) => ['label' => $map[$id]['label'] ?? '—', 'value' => $g->count()])->sortByDesc('value')->values()->all();
        $byYear = $active->filter(fn ($a) => $a->purchase_date)->groupBy(fn ($a) => $a->purchase_date->format('Y'))
            ->map(fn ($g, $y) => ['label' => (string) $y, 'value' => $g->count()])->sortBy('label')->values()->all();

        $movements = EquipmentMovement::whereBetween('created_at', [$p['fromDb'], $p['toDb']])->count();
        $overdue = $this->overdueEquipment($p);
        $count = fn (string ...$codes) => $assets->filter(fn ($a) => in_array($map[$a->status_id]['code'] ?? '', $codes, true))->count();
        $lost = $count('lost', 'stolen');

        $rows = $expiring->take(100)->map(fn ($a) => [
            'asset_tag' => $a->asset_tag, 'name' => $a->name, 'type' => $map[$a->type_id]['label'] ?? '—', 'status' => $map[$a->status_id]['label'] ?? '—',
            'warranty_expires_on' => $a->warranty_expires_on->toDateString(),
            'days_left' => (int) round($p['today']->diffInDays(CarbonImmutable::parse($a->warranty_expires_on->toDateString(), $p['tz']), false)),
        ])->values()->all();

        return [
            'kpis' => [
                $this->kpi('assets_active', $active->count()),
                $this->kpi('assets_in_repair', $count('in_repair')),
                $this->kpi('lost_assets', $lost, null, $lost ? 'bad' : 'good'),
                $this->kpi('warranty_expiring', $expiring->count(), null, $expiring->count() ? 'warn' : 'good'),
                $this->kpi('warranty_expired', $expired),
                $this->kpi('equipment_overdue', $overdue, null, $overdue ? 'warn' : 'good'),
                $this->kpi('movements', $movements),
                $this->kpi('asset_value', $cost, $currency ?: null),
            ],
            'charts' => [
                ['key' => 'by_status', 'type' => 'donut', 'title' => $this->t('chart.by_status'), 'data' => $byStatus],
                ['key' => 'by_type', 'type' => 'bar', 'title' => $this->t('chart.by_type'), 'x' => 'label', 'series' => [['name' => 'value', 'label' => $this->t('col.count'), 'color' => 'brand.6']], 'data' => $byType],
                ['key' => 'by_year', 'type' => 'bar', 'title' => $this->t('chart.acquired_by_year'), 'x' => 'label', 'series' => [['name' => 'value', 'label' => $this->t('col.count'), 'color' => 'secondary.6']], 'data' => $byYear],
            ],
            'table' => $this->table(['asset_tag', 'name', 'type', 'status', 'warranty_expires_on', 'days_left'], $rows),
        ];
    }

    private function overdueEquipment(array $p): int
    {
        return EquipmentMovement::whereHas('status', fn ($q) => $q->where('code', 'checked_out'))->whereDate('expected_return_date', '<', $p['today']->toDateString())->count();
    }
}
