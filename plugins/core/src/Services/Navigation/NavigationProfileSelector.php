<?php

namespace Lasabro\Core\Services\Navigation;

use Illuminate\Support\Facades\DB;
use Lasabro\Core\Services\OrganizationContext;

/** D-07: the profile of the highest-level role that has one, else the organization default, else the system. */
class NavigationProfileSelector
{
    public const DEFAULT_SETTING = 'navigation.default_profile_id';

    public function forUser(OrganizationContext $ctx): ?string
    {
        return $this->select($ctx)['profile_id'];
    }

    /** @return array{profile_id: ?string, code: string, name: ?string, source: string} */
    public function select(OrganizationContext $ctx): array
    {
        $org = $ctx->organizationId();

        if ($ctx->roleIds() !== []) {
            $rows = DB::table('navigation_profile_roles as pr')
                ->join('roles', 'roles.id', '=', 'pr.role_id')
                ->join('navigation_profiles as p', 'p.id', '=', 'pr.profile_id')
                ->where('p.organization_id', $org)->where('pr.organization_id', $org)
                ->whereIn('pr.role_id', $ctx->roleIds())
                ->get(['p.id', 'p.code', 'p.name', 'roles.level', 'roles.code as role_code'])->all();
            if ($rows !== []) {
                // Sorted here so the tie break is byte order whatever the database collation.
                usort($rows, fn ($a, $b) => ((int) $b->level <=> (int) $a->level) ?: strcmp($a->role_code, $b->role_code));

                return ['profile_id' => $rows[0]->id, 'code' => $rows[0]->code, 'name' => $rows[0]->name, 'source' => 'role'];
            }
        }

        // The join ignores a default that points to a deleted profile or one of another organization.
        $default = DB::table('settings as s')->join('navigation_profiles as p', 'p.id', '=', 's.value_text')
            ->where('s.organization_id', $org)->where('p.organization_id', $org)->where('s.key', self::DEFAULT_SETTING)
            ->first(['p.id', 'p.code', 'p.name']);

        return $default
            ? ['profile_id' => $default->id, 'code' => $default->code, 'name' => $default->name, 'source' => 'default']
            : ['profile_id' => null, 'code' => 'system', 'name' => null, 'source' => 'system'];
    }
}
