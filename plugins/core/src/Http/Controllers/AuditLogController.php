<?php

namespace Lasabro\Core\Http\Controllers;

use Illuminate\Http\Request;
use Lasabro\Core\Http\Controllers\Controller;
use Lasabro\Core\Http\Resources\AuditLogResource;
use Lasabro\Core\Models\AuditLog;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Support\AppliesListQuery;

class AuditLogController extends Controller
{
    use AppliesListQuery;

    public function index(Request $request, OrganizationContext $ctx)
    {
        $q = AuditLog::query()->with(['user', 'outcome'])->where('organization_id', $ctx->organizationId());

        return $this->respondList($request, $q, AuditLogResource::class,
            ['action', 'entity_type', 'request_id', 'user.name'], ['created_at', 'action'], ['action', 'entity_type'],
            ['created_at', 'action', 'entity_type', 'entity_id', 'user', 'outcome', 'ip_address']);
    }

    public function show(string $id, OrganizationContext $ctx)
    {
        return new AuditLogResource(AuditLog::with(['user', 'outcome', 'changes'])->where('organization_id', $ctx->organizationId())->findOrFail($id));
    }
}
