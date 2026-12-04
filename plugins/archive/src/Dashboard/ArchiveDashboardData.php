<?php

namespace Lasabro\Archive\Dashboard;

use Lasabro\Archive\Models\ArchiveRecord;
use Lasabro\Core\Contracts\DashboardDataProvider;
use Lasabro\Core\Models\LookupValue;

/** Dashboard widgets of Lasabro.Archive. */
class ArchiveDashboardData implements DashboardDataProvider
{
    public function codes(): array
    {
        return ['stat_transfer_due', 'stat_disposal_due', 'chart_records_by_status'];
    }

    public function data(string $code): mixed
    {
        return match ($code) {
            'stat_transfer_due' => ArchiveRecord::whereHas('status', fn ($q) => $q->where('code', 'inactive'))->whereDate('transfer_due_on', '<=', today())->count(),
            'stat_disposal_due' => ArchiveRecord::whereHas('status', fn ($q) => $q->where('code', 'archived'))->whereDate('retention_until', '<=', today())->where('legal_hold', false)->count(),
            'chart_records_by_status' => $this->recordsByStatus(),
            default => null,
        };
    }

    private function recordsByStatus()
    {
        $counts = ArchiveRecord::selectRaw('status_id, count(*) as c')->groupBy('status_id')->pluck('c', 'status_id');
        $lang = request()->user()->language_id;

        return LookupValue::with('translations')->whereIn('id', $counts->keys())->orderBy('sort_order')->get()
            ->map(fn ($v) => ['name' => $v->label($lang), 'value' => (int) $counts[$v->id], 'color' => ($v->color ?: 'gray').'.6'])->values();
    }
}
