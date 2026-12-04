<?php

namespace Lasabro\Files\Dashboard;

use Lasabro\Core\Contracts\DashboardDataProvider;
use Lasabro\Core\Support\Lookup;
use Lasabro\Files\Models\FileAsset;
use Lasabro\Files\Models\FileDeletionRequest;
use Lasabro\Files\Services\FileAccess;

/** Dashboard widgets of Lasabro.Files. */
class FilesDashboardData implements DashboardDataProvider
{
    public function codes(): array
    {
        return ['stat_files', 'stat_pending_deletions'];
    }

    public function data(string $code): mixed
    {
        return match ($code) {
            'stat_files' => FileAccess::scopeVisible(FileAsset::query())->whereHas('status', fn ($q) => $q->where('code', 'active'))
                ->whereDoesntHave('links', fn ($l) => $l->whereIn('link_type_id', [Lookup::id('file_link_type', 'user_avatar'), Lookup::id('file_link_type', 'org_logo'), ...array_filter([rescue(fn () => Lookup::id('file_link_type', 'trip_expense'), null, false)]), ...array_filter([rescue(fn () => Lookup::id('file_link_type', 'leave_request'), null, false)])]))->count(),
            'stat_pending_deletions' => FileDeletionRequest::whereHas('status', fn ($q) => $q->where('code', 'pending'))->count(),
            default => null,
        };
    }
}
