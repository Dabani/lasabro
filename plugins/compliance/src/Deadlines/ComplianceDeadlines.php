<?php

namespace Lasabro\Compliance\Deadlines;

use Lasabro\Compliance\Models\ComplianceObligation;
use Lasabro\Core\Contracts\DeadlineCheck;
use Lasabro\Core\Models\User;
use Lasabro\Core\Services\Notifier;

/** Deadline alerts of Lasabro.Compliance, sent by ops:check-deadlines (each alert once). */
class ComplianceDeadlines implements DeadlineCheck
{
    public function run(): int
    {
        $n = 0;

        // Compliance calendar: one alert per due date, to the responsible person/role and the compliance managers.
        ComplianceObligation::withoutGlobalScopes()->where('is_active', true)->whereDate('next_due_on', '<=', today())
            ->where(fn ($q) => $q->whereNull('alerted_for')->orWhereColumn('alerted_for', '!=', 'next_due_on'))->get()->each(function ($o) use (&$n) {
                $org = $o->organization_id;
                $to = Notifier::usersWithPermission($org, 'compliance.manage');
                if ($o->responsible_user_id) {
                    $to = $to->push(User::with('language')->find($o->responsible_user_id))->filter();
                }
                if ($o->responsible_role_id) {
                    $to = $to->merge(User::with('language')->whereHas('memberships', fn ($m) => $m->where('organization_id', $org)->whereHas('roles', fn ($r) => $r->whereKey($o->responsible_role_id)))->get());
                }
                Notifier::send($to->unique('id'), 'obligation_due', ['title' => $o->title, 'date' => $o->next_due_on->toDateString()], null, ['in_app', 'email'], $o->link_route ?: '/compliance/calendar', $org);
                $o->update(['alerted_for' => $o->next_due_on]);
                $n++;
            });

        return $n;
    }
}
