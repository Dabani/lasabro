<?php

namespace Lasabro\ServiceDesk\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Lasabro\Core\Http\Controllers\Controller;
use Lasabro\Core\Models\LookupType;
use Lasabro\Core\Services\AuditLogger;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Support\Lookup;
use Lasabro\Files\Http\Resources\FileResource;
use Lasabro\Files\Models\FileAsset;
use Lasabro\Files\Services\FileAccess;
use Lasabro\Files\Services\FileService;
use Lasabro\ServiceDesk\Models\SupportCase;

/**
 * Files attached to a case. The storage, scanning and visibility rules belong to Lasabro.Files; this controller only decides
 * which case the caller may see and what a case allows to be uploaded.
 */
class CaseAttachmentController extends Controller
{
    public function __construct(private OrganizationContext $ctx) {}

    private function caseFor(string $id): SupportCase
    {
        $q = SupportCase::query();
        if (! $this->ctx->can('case.view_all')) {
            $me = request()->user()->id;
            $q->where(fn ($w) => $w->where('requester_id', $me)->orWhere('assignee_id', $me));
        }

        return $q->with('status')->findOrFail($id);
    }

    private function relations(): array
    {
        return ['classification.translations', 'status.translations', 'owner'];
    }

    public function index(Request $request, string $id)
    {
        $case = $this->caseFor($id);
        $q = FileAccess::scopeVisible(FileAsset::query())->with($this->relations())
            ->whereHas('status', fn ($s) => $s->where('code', 'active'))
            ->whereHas('links', fn ($l) => $l->where('link_type_id', Lookup::id('file_link_type', 'case'))->where('link_id', $case->id))
            ->orderByDesc('created_at');

        return FileResource::collection($q->get());
    }

    public function store(Request $request, string $id)
    {
        $case = $this->caseFor($id);
        abort_if(! $this->ctx->can('case.view_all') && in_array($case->status->code, ['closed', 'cancelled'], true), 422, __('api.in_use'));
        $classification = Rule::exists('lookup_values', 'id')->where(fn ($q) => $q->whereIn('lookup_type_id', LookupType::where('code', 'file_classification')->pluck('id')));
        $d = $request->validate(['file' => 'required|file', 'classification_id' => ['nullable', $classification]]);
        abort_if(($d['classification_id'] ?? null) === Lookup::id('file_classification', 'restricted'), 422, __('api.file_case_not_restricted'));

        $asset = FileService::store($request->file('file'), $request->user(), $d, ['type' => 'case', 'id' => $case->id]);
        $asset->load($this->relations());
        AuditLogger::log('file.uploaded', $asset, [], ['name' => $asset->name, 'case' => $case->reference, 'sha256' => $asset->currentVersion->sha256]);

        return (new FileResource($asset))->response()->setStatusCode(201);
    }
}
