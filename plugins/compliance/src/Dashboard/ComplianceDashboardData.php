<?php

namespace Lasabro\Compliance\Dashboard;

use Lasabro\Compliance\Models\AuditFinding;
use Lasabro\Compliance\Models\BackupVerification;
use Lasabro\Compliance\Models\ComplianceObligation;
use Lasabro\Core\Contracts\DashboardDataProvider;

/** Dashboard widgets of Lasabro.Compliance. */
class ComplianceDashboardData implements DashboardDataProvider
{
    public function codes(): array
    {
        return ['stat_obligations_overdue', 'stat_open_findings', 'stat_backup_age'];
    }

    public function data(string $code): mixed
    {
        return match ($code) {
            'stat_obligations_overdue' => ComplianceObligation::where('is_active', true)->whereDate('next_due_on', '<', today())->count(),
            'stat_open_findings' => AuditFinding::whereHas('audit')->whereHas('status', fn ($q) => $q->whereNotIn('code', ['resolved', 'accepted_risk']))->count(),
            'stat_backup_age' => ($b = BackupVerification::orderByDesc('backup_date')->first()) ? $b->backup_date->diffInDays(today()).' d' : '—',
            default => null,
        };
    }
}
