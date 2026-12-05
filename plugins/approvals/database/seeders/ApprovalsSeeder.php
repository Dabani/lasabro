<?php

namespace Lasabro\Approvals\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Approvals\Models\ApprovalFlow;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Models\Role;
use Lasabro\Core\Support\Declared;
use Lasabro\Core\Support\Lookup;

/** Approvals menu, default role grants and the two default approval flows. Nothing legal or financial is seeded: with no active rule every request takes the explicit two-level default flow. */
class ApprovalsSeeder extends Seeder
{
    public function run(): void
    {
        Declared::menu([
            ['approvals', null, 'IconChecklist', '/approvals', 'approval.view', 12],
            ['admin.approval_flows', 'admin.system', 'IconRoute', '/admin/approval-flows', 'approval.configure', 4],
        ]);
        Declared::grant([
            'staff' => ['approval.view'],
            'team_leader' => ['approval.view', 'approval.act'],
            'manager' => ['approval.view', 'approval.act', 'approval.view_all'],
            'admin' => ['approval.view', 'approval.act', 'approval.view_all', 'approval.configure'],
        ]);
        foreach (Organization::all() as $org) {
            $this->flows($org);
        }
    }

    /** Safe defaults: department head then top authority; rule changes go to a manager (a different person than the author). */
    private function flows(Organization $org): void
    {
        $role = fn (string $code) => Role::withoutGlobalScopes()->where('organization_id', $org->id)->where('code', $code)->value('id');
        $mk = function (string $code, string $name, ?string $subject, array $steps) use ($org) {
            $f = ApprovalFlow::withoutGlobalScopes()->updateOrCreate(['organization_id' => $org->id, 'code' => $code, 'version' => 1], [
                'name' => $name, 'subject_type_id' => $subject ? Lookup::id('approval_subject_type', $subject) : null,
                'effective_from' => '2026-01-01', 'is_active' => true,
            ]);
            foreach ($steps as $i => [$label, $type, $roleId, $hours]) {
                $f->steps()->withoutGlobalScopes()->updateOrCreate(['step_order' => $i + 1], [
                    'organization_id' => $org->id, 'label' => $label, 'step_type_id' => Lookup::id('approval_step_type', $type), 'role_id' => $roleId, 'escalate_after_hours' => $hours,
                ]);
            }
        };
        $mk('default_two_level', 'Default explicit approval (department head, then top authority)', null, [
            ['Department head', 'department_head', null, 48],
            ['Top authority', 'role', $role('admin'), 48],
        ]);
        $mk('rule_activation', 'Rule activation (independent approver)', 'rule_activation', [
            ['Rule approver', 'role', $role('manager') ?? $role('admin'), 72],
        ]);
    }
}
