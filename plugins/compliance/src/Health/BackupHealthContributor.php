<?php

namespace Lasabro\Compliance\Health;

use Carbon\Carbon;
use Lasabro\Compliance\Models\BackupVerification;
use Lasabro\Core\Contracts\HealthContributor;

/** Backup freshness: the age of the last verification with result "verified OK" (ops.health.backup_max_age_days). */
class BackupHealthContributor implements HealthContributor
{
    public function key(): string
    {
        return 'backup';
    }

    public function check(): array
    {
        try {
            $d = BackupVerification::whereHas('result', fn ($q) => $q->where('code', 'verified_ok'))->max('backup_date');
            $days = $d ? (int) now()->startOfDay()->diffInDays(Carbon::parse($d)->startOfDay(), true) : null;

            return ['ok' => $days !== null && $days <= (int) config('ops.health.backup_max_age_days', 14), 'days_since_verified_ok' => $days];
        } catch (\Throwable) {
            return ['ok' => false, 'days_since_verified_ok' => null];
        }
    }
}
