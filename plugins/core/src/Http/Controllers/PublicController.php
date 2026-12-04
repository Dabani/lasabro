<?php

namespace Lasabro\Core\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Lasabro\Core\Http\Controllers\Controller;
use Lasabro\Core\Models\Language;
use Lasabro\Core\Models\Organization;

class PublicController extends Controller
{
    /** Pre-login data: languages + branding of the default organization. */
    public function config()
    {
        $org = Organization::whereHas('status', fn ($q) => $q->where('code', 'active'))->orderBy('created_at')->first();

        return response()->json(['data' => [
            'app_name' => $org?->name ?? config('app.name'),
            'has_logo' => (bool) $org?->logo_path,
            'default_language' => config('ops.default_language'),
            'languages' => Language::where('is_active', true)->orderBy('sort_order')->get(['id', 'code', 'name', 'native_name']),
        ]]);
    }

    public function logo()
    {
        $org = Organization::whereNotNull('logo_path')->orderBy('created_at')->first();
        abort_unless($org && Storage::disk(config('ops.files.disk', 'local'))->exists($org->logo_path), 404);

        return Storage::disk(config('ops.files.disk', 'local'))->response($org->logo_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
