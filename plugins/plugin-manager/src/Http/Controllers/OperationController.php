<?php

namespace Lasabro\PluginManager\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Lasabro\Core\Http\Controllers\Controller;
use Lasabro\PluginManager\Models\PluginOperation;
use Lasabro\PluginManager\Support\OperationPresenter;

/** Follows the package operations started from the screen (permission plugins.install). */
class OperationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => PluginOperation::orderByDesc('id')->limit(20)->get()
            ->map(fn (PluginOperation $o) => OperationPresenter::row($o, PHP_INT_MAX))->values()]);
    }

    /** `after` is the number of log lines the screen already has; only the new ones are returned. */
    public function show(Request $request, string $operation): JsonResponse
    {
        $request->validate(['after' => ['sometimes', 'integer', 'min:0']]);

        return response()->json(['data' => OperationPresenter::row(PluginOperation::findOrFail($operation), (int) $request->query('after', 0))]);
    }
}
