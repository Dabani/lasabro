<?php

namespace Lasabro\Meetings\Services\Meetings;

use Illuminate\Support\Collection;
use Lasabro\Approvals\Models\ApprovalRequest;
use Lasabro\Approvals\Models\ApprovalStep;
use Lasabro\Core\Models\User;
use Lasabro\Meetings\Models\MeetingMinuteVersion;

/** Approval step type "meeting_chair": the chair of the meeting the minutes belong to. Unresolved (no chair, or the chair is the requester) -> the engine's top-authority fallback. */
class MinutesChairResolver
{
    public function users(ApprovalRequest $r, ApprovalStep $step): Collection
    {
        $v = MeetingMinuteVersion::with('minutes.meeting')->find($r->subject_id);
        $chair = $v?->minutes?->meeting?->chair_id;

        return $chair ? User::query()->whereKey($chair)->whereHas('status', fn ($s) => $s->where('code', 'active'))->get() : collect();
    }
}
