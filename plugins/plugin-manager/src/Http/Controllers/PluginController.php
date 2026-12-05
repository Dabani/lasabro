<?php

namespace Lasabro\PluginManager\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Lasabro\Core\Http\Controllers\Controller;
use Lasabro\Core\Services\AuditLogger;
use Lasabro\Framework\Packages\PackageManager;
use Lasabro\Framework\Plugin\PluginException;
use Lasabro\Framework\Plugin\PluginManager;
use Lasabro\Framework\Support\SeederDeclarationHandler;
use Lasabro\PluginManager\Support\PluginPresenter;

/**
 * The Plugin Manager API. perm: plugins.view (read) - plugins.manage (install, activate, deactivate, uninstall).
 * Every change is written to the audit log and to the plugin's own history. The manager itself can never be switched off here.
 */
class PluginController extends Controller
{
    public function __construct(private PluginManager $plugins, private PluginPresenter $presenter, private PackageManager $packages)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->presenter->all(), 'meta' => ['packages' => $this->packages->describe(), 'provided' => $this->plugins->provided()]]);
    }

    public function show(string $id): JsonResponse
    {
        return $this->guarded(fn () => ['data' => $this->presenter->detail($id)]);
    }

    public function activate(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['with_dependencies' => ['sometimes', 'boolean'], 'adopt' => ['sometimes', 'boolean']]);

        return $this->guarded(function () use ($id, $data) {
            app(SeederDeclarationHandler::class)->adopt((bool) ($data['adopt'] ?? false));
            $done = $this->plugins->activate($id, (bool) ($data['with_dependencies'] ?? false));
            AuditLogger::log('plugin.activated', null, [], ['plugin' => $id, 'activated' => $done]);

            return ['data' => $this->presenter->detail($id), 'activated' => $done, 'warnings' => $this->plugins->warnings()];
        });
    }

    public function deactivate(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['cascade' => ['sometimes', 'boolean']]);
        if (PluginPresenter::isProtected($id)) {
            abort(422, __(PluginPresenter::lockKey($id)));
        }

        return $this->guarded(function () use ($id, $data) {
            $off = $this->plugins->deactivate($id, (bool) ($data['cascade'] ?? false));
            AuditLogger::log('plugin.deactivated', null, [], ['plugin' => $id, 'deactivated' => $off]);

            return ['data' => $this->presenter->detail($id), 'deactivated' => $off];
        });
    }

    public function install(string $id): JsonResponse
    {
        return $this->guarded(function () use ($id) {
            $done = $this->plugins->install($id);
            AuditLogger::log('plugin.installed', null, [], ['plugin' => $id, 'installed' => $done]);

            return ['data' => $this->presenter->detail($id), 'installed' => $done];
        });
    }

    public function uninstall(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['purge' => ['sometimes', 'boolean'], 'confirm' => ['sometimes', 'string']]);
        if (PluginPresenter::isProtected($id)) {
            abort(422, __(PluginPresenter::lockKey($id)));
        }
        $purge = (bool) ($data['purge'] ?? false);
        if ($purge && ($data['confirm'] ?? null) !== $id) {
            abort(422, __('plugins.confirm_mismatch', ['plugin' => $id]));
        }

        return $this->guarded(function () use ($id, $purge) {
            $this->plugins->uninstall($id, $purge);
            AuditLogger::log('plugin.uninstalled', null, [], ['plugin' => $id, 'purged' => $purge]);

            return ['message' => 'ok'];
        });
    }

    public function discover(): JsonResponse
    {
        return $this->guarded(function () {
            $this->plugins->rebuildCache();

            return ['data' => $this->presenter->all()];
        });
    }

    /** @param callable():array<string,mixed> $work */
    private function guarded(callable $work): JsonResponse
    {
        try {
            return response()->json($work());
        } catch (PluginException $e) {
            abort(422, $e->getMessage());     // rendered in the API's standard error envelope
        }
    }
}
