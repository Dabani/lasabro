<?php

namespace Lasabro\PluginManager\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Lasabro\Core\Http\Controllers\Controller;
use Lasabro\Core\Services\AuditLogger;
use Lasabro\Framework\Packages\PackageManager;
use Lasabro\PluginManager\Jobs\RunPluginOperation;
use Lasabro\PluginManager\Models\PluginOperation;
use Lasabro\PluginManager\Support\OperationPresenter;
use Lasabro\PluginManager\Support\PluginPresenter;

/**
 * Package operations (composer and npm) from the screen. perm: plugins.install.
 * Installing and removing take minutes, so they are queued: the request answers 202 with the operation, a queue worker runs it, and the
 * screen follows its log through OperationController. One operation at a time; at most 6 requests a minute per user.
 * They only run when LASABRO_PACKAGE_MANAGER=web: running composer from a web request is an attack surface, so by default the
 * screen shows the command to run on the server instead. Only allow-listed vendors are accepted (see config/lasabro.php).
 */
class PackageController extends Controller
{
    public function __construct(private PackageManager $packages)
    {
    }

    public function install(Request $request): JsonResponse
    {
        $data = $request->validate(['package' => ['required', 'string', 'max:200'], 'activate' => ['sometimes', 'boolean'], 'adopt' => ['sometimes', 'boolean'], 'web' => ['sometimes', 'boolean']]);
        $this->requireWebMode("php artisan lasabro:plugin:require {$data['package']}" . (($data['activate'] ?? false) ? ' --activate' : ''));

        return $this->start($request, 'install', $data['package'], [
            'activate' => (bool) ($data['activate'] ?? false), 'adopt' => (bool) ($data['adopt'] ?? false), 'web' => (bool) ($data['web'] ?? false),
        ], 'plugin.package_requested');
    }

    public function remove(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['purge' => ['sometimes', 'boolean'], 'confirm' => ['sometimes', 'string'], 'web' => ['sometimes', 'boolean']]);
        if (PluginPresenter::isProtected($id)) {
            abort(422, __(PluginPresenter::lockKey($id)));
        }
        $purge = (bool) ($data['purge'] ?? false);
        if ($purge && ($data['confirm'] ?? null) !== $id) {
            abort(422, __('plugins.confirm_mismatch', ['plugin' => $id]));
        }
        $this->requireWebMode("php artisan lasabro:plugin:remove {$id}" . ($purge ? ' --purge' : ''));

        return $this->start($request, 'remove', $id, ['purge' => $purge, 'web' => (bool) ($data['web'] ?? false)], 'plugin.package_removal_requested');
    }

    /** The dependency audit (`composer audit` / `npm audit`) is queued like an install: its output arrives in the operation's log. */
    public function audit(Request $request): JsonResponse
    {
        $data = $request->validate(['manager' => ['required', 'in:composer,npm']]);
        $this->requireWebMode("php artisan lasabro:package:audit {$data['manager']}");

        return $this->start($request, 'audit', $data['manager'], ['manager' => $data['manager']], 'plugin.package_audit_requested');
    }

    /** Package operations only run from the screen when the server allows it; otherwise the message names the command to run on the server instead. */
    private function requireWebMode(string $command): void
    {
        if ($this->packages->mode() === 'disabled') {
            abort(403, __('plugins.package_manager_disabled'));
        }
        if (! $this->packages->webEnabled()) {
            abort(403, __('plugins.package_manager_cli_only') . ' ' . $command);
        }
    }

    /**
     * Records the operation and hands it to the queue. The audit entry is written now, with the person who asked; how it ended is in the
     * operation's log. Answers 202: the work has not run yet.
     *
     * @param array<string, mixed> $options
     */
    private function start(Request $request, string $kind, string $subject, array $options, string $auditAction): JsonResponse
    {
        PluginOperation::unfinished()->where('created_at', '<', now()->subMinutes(PluginOperation::STALE_AFTER_MINUTES))->get()->each(function (PluginOperation $o) {
            $o->appendLog('✘ abandoned: no worker finished this operation');
            $o->update(['status' => PluginOperation::FAILED, 'finished_at' => now()]);
        });
        if (PluginOperation::unfinished()->exists()) {
            abort(409, __('plugins.operation_running'));
        }
        $op = PluginOperation::create(['user_id' => $request->user()->id, 'kind' => $kind, 'subject' => $subject, 'options' => $options, 'status' => PluginOperation::QUEUED]);
        AuditLogger::log($auditAction, null, [], ['operation' => $op->id, 'subject' => $subject] + $options);
        RunPluginOperation::dispatch($op->id);

        return response()->json(['data' => OperationPresenter::row($op->fresh())], 202);
    }
}
