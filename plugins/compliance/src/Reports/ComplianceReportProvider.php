<?php

namespace Lasabro\Compliance\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Lasabro\Compliance\Models\AuditFinding;
use Lasabro\Compliance\Models\BackupVerification;
use Lasabro\Compliance\Models\ComplianceAudit;
use Lasabro\Compliance\Models\ComplianceObligation;
use Lasabro\Compliance\Models\ObligationCompletion;
use Lasabro\Compliance\Models\TrainingSession;
use Lasabro\Core\Models\Membership;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Reports\Contracts\ContributesToExecutiveOverview;
use Lasabro\Reports\Contracts\ReportProvider;
use Lasabro\Reports\Services\ReportService;
use Lasabro\Reports\Support\BuildsReports;

/**
 * Compliance and training reports, and their share of the executive overview.
 */
class ComplianceReportProvider implements ReportProvider, ContributesToExecutiveOverview
{
    use BuildsReports;

    public function __construct(private OrganizationContext $ctx) {}

    public function definitions(): array
    {
        return [
            'compliance' => ['compliance', 'IconShieldCheck', ['compliance.view'], false],
            'training' => ['compliance', 'IconSchool', ['training.manage', 'compliance.view'], false],
        ];
    }

    public function build(string $code, array $period): array
    {
        return match ($code) {
            'compliance' => $this->compliance($period),
            'training' => $this->training($period),
            default => abort(404),
        };
    }

    public function executiveIndicators(array $period): array
    {
        $today = $period['today']->toDateString();
        $obligations = ComplianceObligation::where('is_active', true)->whereDate('next_due_on', '<', $today)->count();
        $findings = $this->openFindings()->count();
        $lastOk = $this->daysSinceLastOkBackup($period);
        $backupTone = $lastOk === null ? 'bad' : ($lastOk > 14 ? 'bad' : ($lastOk > 7 ? 'warn' : 'good'));

        return [
            'kpis' => [
                50 => $this->kpi('obligations_overdue', $obligations, null, $this->tone($obligations, 1, 3)),
                60 => $this->kpi('open_findings', $findings, null, $this->tone($findings, 1, 10)),
                70 => $this->kpi('days_since_backup', $lastOk, 'days', $backupTone),
            ],
            'risk' => [50 => ['key' => 'obligations_overdue', 'value' => $obligations], 60 => ['key' => 'open_findings', 'value' => $findings]],
        ];
    }

    private function compliance(array $p): array
    {
        $today = $p['today']->toDateString();
        $obligations = ComplianceObligation::with('frequency.translations')->where('is_active', true)->orderBy('next_due_on')->get();
        $overdue = $obligations->filter(fn ($o) => $o->next_due_on->toDateString() < $today)->count();

        $completions = ObligationCompletion::whereIn('obligation_id', ComplianceObligation::pluck('id'))
            ->whereBetween('completed_on', [$p['from']->toDateString(), $p['to']->toDateString()])->get(['due_on', 'completed_on']);
        $onTime = $completions->isEmpty() ? null : round(100 * $completions->filter(fn ($c) => $c->completed_on->lte($c->due_on))->count() / $completions->count(), 1);

        $findings = AuditFinding::whereHas('audit')->limit(ReportService::ROW_CAP)->get(['id', 'severity_id', 'status_id', 'due_on']);
        $map = $this->lookupMap($findings->pluck('severity_id')->merge($findings->pluck('status_id')));
        $open = $findings->filter(fn ($f) => ! in_array($map[$f->status_id]['code'] ?? '', ['resolved', 'accepted_risk'], true));
        $overdueFindings = $open->filter(fn ($f) => $f->due_on && $f->due_on->toDateString() < $today)->count();
        $bySeverity = $open->groupBy('severity_id')->map(fn ($g, $id) => ['label' => $map[$id]['label'] ?? '—', 'sort' => $map[$id]['sort'] ?? 0, 'value' => $g->count()])
            ->sortBy('sort')->values()->map(fn ($r) => Arr::except($r, 'sort'))->all();
        $byStatus = $findings->groupBy('status_id')->map(fn ($g, $id) => ['name' => $map[$id]['label'] ?? '—', 'value' => $g->count(), 'color' => $this->color($map[$id]['color'] ?? null)])->values()->all();

        $auditsDone = ComplianceAudit::whereBetween('completed_on', [$p['from']->toDateString(), $p['to']->toDateString()])->count();

        $verifs = BackupVerification::whereBetween('backup_date', [$p['from']->toDateString(), $p['to']->toDateString()])->limit(ReportService::ROW_CAP)->get(['backup_date', 'result_id']);
        $rmap = $this->lookupMap($verifs->pluck('result_id'));
        $okCount = $verifs->filter(fn ($v) => ($rmap[$v->result_id]['code'] ?? '') === 'verified_ok')->count();
        $okRate = $verifs->isEmpty() ? null : round(100 * $okCount / $verifs->count(), 1);

        $b = $this->buckets($p);
        $stack = [];
        foreach ($b['keys'] as $k) {
            $stack[$k] = ['label' => $b['labels'][$k], 'ok' => 0, 'issues' => 0, 'failed' => 0];
        }
        foreach ($verifs as $v) {
            $k = $this->bucketKey(CarbonImmutable::parse($v->backup_date->toDateString(), $p['tz']), $b['granularity']);
            if (! isset($stack[$k])) {
                continue;
            }
            $c = $rmap[$v->result_id]['code'] ?? '';
            $stack[$k][$c === 'verified_ok' ? 'ok' : ($c === 'failed' ? 'failed' : 'issues')]++;
        }

        $lastOk = $this->daysSinceLastOkBackup($p);
        $soon = $p['today']->addDays(14)->toDateString();
        $rows = $obligations->map(fn ($o) => [
            'duty' => $o->title, 'frequency' => $o->frequency?->label($this->langId()) ?? '—', 'next_due_on' => $o->next_due_on->toDateString(),
            'last_completed_on' => $o->last_completed_on?->toDateString() ?? '—',
            'status' => $o->next_due_on->toDateString() < $today ? $this->t('status.overdue') : ($o->next_due_on->toDateString() <= $soon ? $this->t('status.due_soon') : $this->t('status.on_track')),
        ])->all();

        return [
            'kpis' => [
                $this->kpi('obligations_overdue', $overdue, null, $overdue ? 'bad' : 'good'),
                $this->kpi('on_time_rate', $onTime, 'percent', $onTime === null ? null : ($onTime >= 90 ? 'good' : ($onTime >= 70 ? 'warn' : 'bad'))),
                $this->kpi('open_findings', $open->count(), null, $open->count() ? 'warn' : 'good'),
                $this->kpi('findings_overdue', $overdueFindings, null, $overdueFindings ? 'bad' : 'good'),
                $this->kpi('audits_completed', $auditsDone),
                $this->kpi('backup_ok_rate', $okRate, 'percent', $okRate === null ? null : ($okRate >= 95 ? 'good' : ($okRate >= 80 ? 'warn' : 'bad'))),
                $this->kpi('days_since_backup', $lastOk, 'days', $lastOk === null ? 'bad' : ($lastOk > 14 ? 'bad' : ($lastOk > 7 ? 'warn' : 'good'))),
            ],
            'charts' => [
                ['key' => 'findings_severity', 'type' => 'bar', 'title' => $this->t('chart.findings_by_severity'), 'x' => 'label', 'series' => [['name' => 'value', 'label' => $this->t('col.count'), 'color' => 'red.6']], 'data' => $bySeverity],
                ['key' => 'findings_status', 'type' => 'donut', 'title' => $this->t('chart.findings_by_status'), 'data' => $byStatus],
                ['key' => 'backup_results', 'type' => 'stacked_bar', 'title' => $this->t('chart.backup_results'), 'x' => 'label',
                    'series' => [['name' => 'ok', 'label' => $this->t('col.ok'), 'color' => 'green.6'], ['name' => 'issues', 'label' => $this->t('col.issues'), 'color' => 'orange.6'], ['name' => 'failed', 'label' => $this->t('col.failed'), 'color' => 'red.6']],
                    'data' => array_values($stack)],
            ],
            'table' => $this->table(['duty', 'frequency', 'next_due_on', 'last_completed_on', 'status'], $rows),
        ];
    }

    private function training(array $p): array
    {
        $sessions = TrainingSession::with(['topic.translations', 'attendees'])->whereBetween('session_date', [$p['fromDb'], $p['toDb']])
            ->whereHas('status', fn ($q) => $q->where('code', 'held'))->orderBy('session_date')->limit(1000)->get();
        $mandatory = $sessions->where('is_mandatory', true);
        $invited = $sessions->sum(fn ($s) => $s->attendees->count());
        $attended = $sessions->sum(fn ($s) => $s->attendees->where('attended', true)->count());
        $rate = $invited ? round(100 * $attended / $invited, 1) : null;

        // Same definition as the quarterly training report: active members with no attendance at any mandatory session held in the period.
        $members = Membership::where('organization_id', $this->ctx->organizationId())->whereHas('status', fn ($s) => $s->where('code', 'active'))->pluck('user_id');
        $attendedIds = $mandatory->flatMap(fn ($s) => $s->attendees->where('attended', true)->pluck('user_id'))->unique();
        $without = $mandatory->isEmpty() ? null : $members->reject(fn ($id) => $attendedIds->contains($id))->count();

        $rows = $sessions->map(function ($s) use ($p) {
            $inv = $s->attendees->count();
            $att = $s->attendees->where('attended', true)->count();

            return [
                'date' => $s->session_date->setTimezone($p['tz'])->toDateString(), 'title' => $s->title, 'topic' => $s->topic?->label($this->langId()) ?? '—',
                'mandatory' => $this->t($s->is_mandatory ? 'yes' : 'no'), 'invited' => $inv, 'attended' => $att,
                'rate' => $inv ? round(100 * $att / $inv, 1).' %' : '—',
            ];
        })->values()->all();
        $chart = $sessions->map(fn ($s) => [
            'label' => $s->session_date->setTimezone($p['tz'])->format('d/m').' '.Str::limit($s->title, 18),
            'invited' => $s->attendees->count(), 'attended' => $s->attendees->where('attended', true)->count(),
        ])->values()->all();

        return [
            'kpis' => [
                $this->kpi('sessions_held', $sessions->count()),
                $this->kpi('mandatory_held', $mandatory->count()),
                $this->kpi('invited', $invited),
                $this->kpi('attended', $attended),
                $this->kpi('attendance_rate', $rate, 'percent', $rate === null ? null : ($rate >= 85 ? 'good' : ($rate >= 60 ? 'warn' : 'bad'))),
                $this->kpi('people_without_attendance', $without, null, $without === null ? null : ($without ? 'warn' : 'good')),
            ],
            'charts' => [
                ['key' => 'attendance', 'type' => 'bar', 'title' => $this->t('chart.attendance_by_session'), 'x' => 'label',
                    'series' => [['name' => 'invited', 'label' => $this->t('col.invited'), 'color' => 'gray.5'], ['name' => 'attended', 'label' => $this->t('col.attended'), 'color' => 'secondary.6']], 'data' => $chart],
            ],
            'table' => $this->table(['date', 'title', 'topic', 'mandatory', 'invited', 'attended', 'rate'], $rows),
        ];
    }

    private function openFindings()
    {
        return AuditFinding::whereHas('audit')->whereHas('status', fn ($q) => $q->whereNotIn('code', ['resolved', 'accepted_risk']));
    }

    private function daysSinceLastOkBackup(array $p): ?int
    {
        $d = BackupVerification::whereHas('result', fn ($q) => $q->where('code', 'verified_ok'))->max('backup_date');

        return $d ? (int) round(CarbonImmutable::parse((string) $d, $p['tz'])->startOfDay()->diffInDays($p['today'])) : null;
    }
}
