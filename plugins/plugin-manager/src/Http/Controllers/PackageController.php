<?php

namespace Lasabro\PluginManager\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Lasabro\Core\Http\Controllers\Controller;
use Lasabro\Core\Services\AuditLogger;
use Lasabro\Framework\Packages\InstallReport;
use Lasabro\Framework\Packages\PackageException;
use Lasabro\Framework\Packages\PackageManager;
use Lasabro\Framework\Packages\PluginInstaller;
use Lasabro\Framework\Plugin\PluginException;
use Lasabro\Framework\Plugin\PluginManager;
use Lasabro\PluginManager\Support\PluginPresenter;

/**
 * Package operations (composer and npm) from the screen. perm: plugins.install.
 * They only run when LASABRO_PACKAGE_MANAGER=web: running composer from a web request is an attack surface, so by default the
 * screen shows the command to run on the server instead. Only allow-listed vendors are accepted (see config/lasabro.php).
 */
class PackageController extends Controller
{
    public function __construct(private PackageManager $packages, private PluginInstaller $installer, private PluginManager $plugins)
    {
    }

    public function install(Request $request): JsonResponse
    {
        $data = $request->validate(['package' => ['required', 'string', 'max:200'], 'activate' => ['sometimes', 'boolean'], 'adopt' => ['sometimes', 'boolean'], 'web' => ['sometimes', 'boolean']]);
        $this->requireWebMode("php artisan lasabro:plugin:require {$data['package']}" . (($data['activate'] ?? false) ? ' --activate' : ''));

        return $this->report(function () use ($data) {
            @set_time_limit(0);
            $report = $this->installer->install($data['package'], (bool) ($data['activate'] ?? false), (bool) ($data['adopt'] ?? false), (bool) ($data['web'] ?? false));
            AuditLogger::log('plugin.package_required', null, [], ['package' => $data['package'], 'ok' => $report->ok()]);

            return $report;
        });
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

        return $this->report(function () use ($id, $purge, $data) {
            @set_time_limit(0);
            $report = $this->installer->remove($this->plugins, $id, $purge, (bool) ($data['web'] ?? false));
            AuditLogger::log('plugin.package_removed', null, [], ['plugin' => $id, 'purged' => $purge, 'ok' => $report->ok()]);

            return $report;
        });
    }

    public function audit(Request $request): JsonResponse
    {
        $data = $request->validate(['manager' => ['required', 'in:composer,npm']]);
        $this->requireWebMode("php artisan lasabro:package:audit {$data['manager']}");
        try {
            @set_time_limit(0);
            $result = $this->packages->audit($data['manager']);
        } catch (PackageException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['ok' => $result->ok(), 'output' => $result->output]);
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

    /** @param callable():InstallReport $work */
    private function report(callable $work): JsonResponse
    {
        try {
            $report = $work();
        } catch (PackageException|PluginException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['ok' => $report->ok(), 'steps' => $report->steps()]);   // the operation ran: `ok` and the steps say how it went
    }
}
