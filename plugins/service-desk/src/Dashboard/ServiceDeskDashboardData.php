<?php

namespace Lasabro\ServiceDesk\Dashboard;

use Lasabro\Core\Contracts\DashboardDataProvider;
use Lasabro\Core\Models\LookupValue;
use Lasabro\ServiceDesk\Models\Asset;
use Lasabro\ServiceDesk\Models\EquipmentMovement;
use Lasabro\ServiceDesk\Models\SupportCase;

/** Dashboard widgets of Lasabro.ServiceDesk. */
class ServiceDeskDashboardData implements DashboardDataProvider
{
    public function codes(): array
    {
        return ['stat_open_cases', 'stat_my_cases', 'chart_cases_by_status', 'stat_assets', 'stat_overdue_equipment', 'stat_open_incidents', 'chart_assets_by_status'];
    }

    public function data(string $code): mixed
    {
        return match ($code) {
            'stat_open_cases' => SupportCase::whereHas('status', fn ($q) => $q->whereNotIn('code', ['resolved', 'closed', 'cancelled']))->count(),
            'stat_my_cases' => SupportCase::where('requester_id', request()->user()->id)->whereHas('status', fn ($q) => $q->whereNotIn('code', ['resolved', 'closed', 'cancelled']))->count(),
            'chart_cases_by_status' => $this->casesByStatus(),
            'stat_assets' => Asset::whereHas('status', fn ($q) => $q->where('code', '!=', 'retired'))->count(),
            'stat_overdue_equipment' => EquipmentMovement::whereHas('status', fn ($q) => $q->where('code', 'checked_out'))->whereDate('expected_return_date', '<', today())->count(),
            'stat_open_incidents' => SupportCase::whereHas('type', fn ($q) => $q->where('code', 'incident'))->whereHas('status', fn ($q) => $q->whereNotIn('code', ['resolved', 'closed', 'cancelled']))->count(),
            'chart_assets_by_status' => $this->assetsByStatus(),
            default => null,
        };
    }

    private function casesByStatus()
    {
        $counts = SupportCase::selectRaw('status_id, count(*) as c')->groupBy('status_id')->pluck('c', 'status_id');
        $lang = request()->user()->language_id;

        return LookupValue::with('translations')->whereIn('id', $counts->keys())->orderBy('sort_order')->get()
            ->map(fn ($v) => ['name' => $v->label($lang), 'value' => (int) $counts[$v->id], 'color' => ($v->color ?: 'gray').'.6'])->values();
    }

    private function assetsByStatus()
    {
        $counts = Asset::selectRaw('status_id, count(*) as c')->groupBy('status_id')->pluck('c', 'status_id');
        $lang = request()->user()->language_id;

        return LookupValue::with('translations')->whereIn('id', $counts->keys())->orderBy('sort_order')->get()
            ->map(fn ($v) => ['name' => $v->label($lang), 'value' => (int) $counts[$v->id], 'color' => ($v->color ?: 'gray').'.6'])->values();
    }
}
