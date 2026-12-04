<?php

namespace Lasabro\Archive\Reports;

use Illuminate\Support\Arr;
use Lasabro\Archive\Models\ArchiveAccessLog;
use Lasabro\Archive\Models\ArchiveRecord;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Reports\Contracts\ContributesToExecutiveOverview;
use Lasabro\Reports\Contracts\ReportProvider;
use Lasabro\Reports\Services\ReportService;
use Lasabro\Reports\Support\BuildsReports;

/**
 * Archive and records report, and its share of the executive overview.
 */
class ArchiveReportProvider implements ReportProvider, ContributesToExecutiveOverview
{
    use BuildsReports;

    public function __construct(private OrganizationContext $ctx) {}

    public function definitions(): array
    {
        return [
            'archive' => ['archive', 'IconFolders', ['archive.view'], false],
        ];
    }

    public function build(string $code, array $period): array
    {
        return match ($code) {
            'archive' => $this->archive($period),
            default => abort(404),
        };
    }

    public function executiveIndicators(array $period): array
    {
        $today = $period['today']->toDateString();
        $transferDue = ArchiveRecord::whereHas('status', fn ($q) => $q->where('code', 'inactive'))->whereDate('transfer_due_on', '<', $today)->count();
        $disposalDue = ArchiveRecord::whereHas('status', fn ($q) => $q->where('code', 'archived'))->whereDate('retention_until', '<=', $today)->where('legal_hold', false)->count();

        return [
            'kpis' => [40 => $this->kpi('disposal_due', $disposalDue, null, $this->tone($disposalDue, 1, 20))],
            'risk' => [30 => ['key' => 'transfer_overdue', 'value' => $transferDue], 40 => ['key' => 'disposal_due', 'value' => $disposalDue]],
        ];
    }

    private function archive(array $p): array
    {
        $recs = ArchiveRecord::limit(ReportService::ROW_CAP)->get(['id', 'status_id', 'category_id', 'retention_until', 'transfer_due_on', 'legal_hold']);
        $map = $this->lookupMap($recs->pluck('status_id')->merge($recs->pluck('category_id')));
        $code = fn ($r) => $map[$r->status_id]['code'] ?? '';
        $today = $p['today']->toDateString();
        $live = $recs->reject(fn ($r) => $code($r) === 'disposed');

        $transferOverdue = $recs->filter(fn ($r) => $code($r) === 'inactive' && $r->transfer_due_on && $r->transfer_due_on->toDateString() < $today)->count();
        $disposalDue = $recs->filter(fn ($r) => $code($r) === 'archived' && ! $r->legal_hold && $r->retention_until && $r->retention_until->toDateString() <= $today)->count();
        $holds = $live->filter(fn ($r) => $r->legal_hold)->count();

        $logs = ArchiveAccessLog::whereBetween('created_at', [$p['fromDb'], $p['toDb']])->limit(ReportService::ROW_CAP)->get(['created_at']);
        $overdueReturns = ArchiveAccessLog::whereHas('status', fn ($q) => $q->where('code', 'authorized'))->whereNull('returned_at')->whereDate('due_back_on', '<', $today)->count();

        $b = $this->buckets($p);
        $perBucket = $this->countByBucket($logs->pluck('created_at'), $b, $p);
        $accessSeries = array_map(fn ($k) => ['label' => $b['labels'][$k], 'requests' => $perBucket[$k]], $b['keys']);

        $byStatus = $recs->groupBy('status_id')->map(fn ($g, $id) => ['name' => $map[$id]['label'] ?? '—', 'sort' => $map[$id]['sort'] ?? 0, 'value' => $g->count(), 'color' => $this->color($map[$id]['color'] ?? null)])
            ->sortBy('sort')->values()->map(fn ($r) => Arr::except($r, 'sort'))->all();
        $byCategory = $live->groupBy('category_id')->map(fn ($g, $id) => ['label' => $map[$id]['label'] ?? '—', 'value' => $g->count()])->sortByDesc('value')->values()->all();

        $year = (int) $p['today']->format('Y');
        $forecast = [];
        for ($y = $year; $y <= $year + 5; $y++) {
            $forecast[] = ['label' => (string) $y, 'value' => $live->filter(fn ($r) => $r->retention_until && (int) $r->retention_until->format('Y') === $y)->count()];
        }

        $statusCodes = ['active', 'inactive', 'archived', 'disposal_pending', 'disposed'];
        $rows = $recs->groupBy('category_id')->map(function ($g, $id) use ($map, $statusCodes, $code) {
            $row = ['category' => $map[$id]['label'] ?? '—'];
            foreach ($statusCodes as $s) {
                $row[$s] = $g->filter(fn ($r) => $code($r) === $s)->count();
            }
            $row['total'] = $g->count();

            return $row;
        })->sortByDesc('total')->values()->all();

        $n = fn (string $c) => $recs->filter(fn ($r) => $code($r) === $c)->count();

        return [
            'kpis' => [
                $this->kpi('records_live', $live->count()),
                $this->kpi('records_active', $n('active')),
                $this->kpi('records_archived', $n('archived')),
                $this->kpi('transfer_overdue', $transferOverdue, null, $transferOverdue ? 'warn' : 'good'),
                $this->kpi('disposal_due', $disposalDue, null, $disposalDue ? 'warn' : 'good'),
                $this->kpi('legal_holds', $holds),
                $this->kpi('access_requests', $logs->count()),
                $this->kpi('returns_overdue', $overdueReturns, null, $overdueReturns ? 'bad' : 'good'),
            ],
            'charts' => [
                ['key' => 'by_status', 'type' => 'donut', 'title' => $this->t('chart.by_status'), 'data' => $byStatus],
                ['key' => 'by_category', 'type' => 'bar', 'title' => $this->t('chart.by_category'), 'x' => 'label', 'series' => [['name' => 'value', 'label' => $this->t('col.count'), 'color' => 'brand.6']], 'data' => $byCategory],
                ['key' => 'access_trend', 'type' => 'line', 'title' => $this->t('chart.access_requests'), 'x' => 'label', 'series' => [['name' => 'requests', 'label' => $this->t('kpi.access_requests'), 'color' => 'secondary.6']], 'data' => $accessSeries],
                ['key' => 'retention_forecast', 'type' => 'bar', 'title' => $this->t('chart.retention_forecast'), 'x' => 'label', 'series' => [['name' => 'value', 'label' => $this->t('col.count'), 'color' => 'orange.6']], 'data' => $forecast],
            ],
            'table' => $this->table(['category', ...$statusCodes, 'total'], $rows),
        ];
    }
}
