<?php

namespace Lasabro\Reports\Services;

use Lasabro\Core\Models\NotificationDelivery;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Reports\Contracts\ReportProvider;
use Lasabro\Reports\Services\ReportService;
use Lasabro\Reports\Support\BuildsReports;

/**
 * Notification delivery report (e-mail, SMS and in-app deliveries, failures and scrubbed error texts).
 */
class DeliveryReportProvider implements ReportProvider
{
    use BuildsReports;

    public function __construct(private OrganizationContext $ctx) {}

    public function definitions(): array
    {
        return ['delivery' => ['system', 'IconSend', ['audit_log.view'], false]];
    }

    public function build(string $code, array $period): array
    {
        return $this->delivery($period);
    }

    private function delivery(array $p): array
    {
        $rows = NotificationDelivery::whereBetween('created_at', [$p['fromDb'], $p['toDb']])->limit(ReportService::ROW_CAP)->get(['channel_id', 'status_id', 'created_at', 'attempts', 'error']);
        $map = $this->lookupMap($rows->pluck('channel_id')->merge($rows->pluck('status_id')));
        $st = fn ($r) => $map[$r->status_id]['code'] ?? '';
        $sent = $rows->filter(fn ($r) => $st($r) === 'sent')->count();
        $failed = $rows->filter(fn ($r) => $st($r) === 'failed')->count();
        $pending = $rows->filter(fn ($r) => $st($r) === 'pending')->count();
        $final = $sent + $failed;
        $failRate = $final ? round(100 * $failed / $final, 1) : null;
        $avgAttempts = $rows->isEmpty() ? null : round((float) $rows->avg('attempts'), 2);

        $b = $this->buckets($p);
        $sentB = $this->countByBucket($rows->filter(fn ($r) => $st($r) === 'sent')->pluck('created_at'), $b, $p);
        $failB = $this->countByBucket($rows->filter(fn ($r) => $st($r) === 'failed')->pluck('created_at'), $b, $p);
        $trend = array_map(fn ($k) => ['label' => $b['labels'][$k], 'sent' => $sentB[$k], 'failed' => $failB[$k]], $b['keys']);

        $byChannel = $rows->groupBy('channel_id')->map(fn ($g, $id) => [
            'label' => $map[$id]['label'] ?? '—', 'sent' => $g->filter(fn ($r) => $st($r) === 'sent')->count(),
            'failed' => $g->filter(fn ($r) => $st($r) === 'failed')->count(), 'pending' => $g->filter(fn ($r) => $st($r) === 'pending')->count(),
        ])->values()->all();

        // Error text is grouped and scrubbed: e-mail addresses and long digit runs (phone numbers) never leave the server.
        $errors = $rows->filter(fn ($r) => $st($r) === 'failed' && $r->error)->groupBy(function ($r) use ($map) {
            $e = preg_replace('/[\w.+-]+@[\w-]+\.[\w.-]+/', '[email]', (string) $r->error);
            $e = preg_replace('/\+?\d[\d\s-]{6,}\d/', '[number]', (string) $e);

            return ($map[$r->channel_id]['label'] ?? '—').'||'.mb_substr((string) $e, 0, 120);
        })->map(function ($g, $key) {
            [$channel, $error] = explode('||', $key, 2);

            return ['channel' => $channel, 'error' => $error, 'count' => $g->count()];
        })->sortByDesc('count')->take(50)->values()->all();

        return [
            'kpis' => [
                $this->kpi('deliveries', $rows->count()),
                $this->kpi('sent', $sent),
                $this->kpi('failed', $failed, null, $failed ? 'warn' : 'good'),
                $this->kpi('pending', $pending),
                $this->kpi('failure_rate', $failRate, 'percent', $failRate === null ? null : ($failRate <= 2 ? 'good' : ($failRate <= 10 ? 'warn' : 'bad'))),
                $this->kpi('avg_attempts', $avgAttempts),
            ],
            'charts' => [
                ['key' => 'delivery_trend', 'type' => 'line', 'title' => $this->t('chart.delivery_trend'), 'x' => 'label', 'series' => [['name' => 'sent', 'label' => $this->t('col.sent'), 'color' => 'green.6'], ['name' => 'failed', 'label' => $this->t('col.failed'), 'color' => 'red.6']], 'data' => $trend],
                ['key' => 'by_channel', 'type' => 'stacked_bar', 'title' => $this->t('chart.by_channel'), 'x' => 'label', 'series' => [['name' => 'sent', 'label' => $this->t('col.sent'), 'color' => 'green.6'], ['name' => 'failed', 'label' => $this->t('col.failed'), 'color' => 'red.6'], ['name' => 'pending', 'label' => $this->t('col.pending'), 'color' => 'yellow.6']], 'data' => $byChannel],
            ],
            'table' => $this->table(['channel', 'error', 'count'], $errors),
        ];
    }
}
