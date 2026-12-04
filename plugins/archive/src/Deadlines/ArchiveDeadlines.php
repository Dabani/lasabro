<?php

namespace Lasabro\Archive\Deadlines;

use Lasabro\Archive\Models\ArchiveRecord;
use Lasabro\Core\Contracts\DeadlineCheck;
use Lasabro\Core\Services\Notifier;

/** Deadline alerts of Lasabro.Archive, sent by ops:check-deadlines (each alert once). */
class ArchiveDeadlines implements DeadlineCheck
{
    public function run(): int
    {
        $n = 0;

        // Inactive physical records that missed the transfer-to-archive window (one alert per organization per run).
        ArchiveRecord::withoutGlobalScopes()->whereHas('status', fn ($s) => $s->where('code', 'inactive'))->whereNull('transfer_alerted_at')->whereDate('transfer_due_on', '<', today())->get()
            ->groupBy('organization_id')->each(function ($recs, $org) use (&$n) {
                Notifier::send(Notifier::usersWithPermission($org, 'archive.manage'), 'record_transfer_due', ['count' => $recs->count()], null, ['in_app', 'email'], '/archive/records?due=transfer', $org);
                ArchiveRecord::withoutGlobalScopes()->whereIn('id', $recs->pluck('id'))->update(['transfer_alerted_at' => now()]);
                $n++;
            });

        // Archived records whose retention ended and that are free to be proposed for disposal.
        ArchiveRecord::withoutGlobalScopes()->whereHas('status', fn ($s) => $s->where('code', 'archived'))->whereNull('retention_alerted_at')->where('legal_hold', false)->whereDate('retention_until', '<', today())->get()
            ->groupBy('organization_id')->each(function ($recs, $org) use (&$n) {
                $to = Notifier::usersWithPermission($org, 'archive.manage')->merge(Notifier::usersWithPermission($org, 'archive.approve_disposal'))->unique('id');
                Notifier::send($to, 'record_retention_due', ['count' => $recs->count()], null, ['in_app', 'email'], '/archive/disposal', $org);
                ArchiveRecord::withoutGlobalScopes()->whereIn('id', $recs->pluck('id'))->update(['retention_alerted_at' => now()]);
                $n++;
            });

        return $n;
    }
}
