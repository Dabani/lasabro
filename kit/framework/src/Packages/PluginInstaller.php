<?php

declare(strict_types=1);

namespace Lasabro\Framework\Packages;

use Lasabro\Framework\Plugin\PluginException;
use Lasabro\Framework\Plugin\PluginManager;

/**
 * The multi-step sequences behind `lasabro:plugin:require` / `remove` and the Plugin Manager screen, so both do exactly the same thing.
 *
 * Steps that need the new package to be loaded (migrate, discover, activate) run in a fresh PHP process through PackageManager::artisan(),
 * because the process that ran composer has not loaded the package.
 */
final class PluginInstaller
{
    /** @param callable(string):(array<string,mixed>|null) $manifestReader reads extra.lasabro of an installed composer package, null when it is not a plugin */
    public function __construct(private readonly PackageManager $packages, private $manifestReader)
    {
    }

    /** @param ?\Closure $listener called as each step begins and ends (see InstallReport) */
    public function install(string $package, bool $activate = false, bool $adopt = false, bool $web = false, ?\Closure $listener = null): InstallReport
    {
        $report = new InstallReport($listener);
        [$name] = $this->packages->parse(PackageManager::COMPOSER, $package);
        if (! $this->step($report, "composer require {$package}", fn () => $this->packages->add(PackageManager::COMPOSER, $package))) {
            return $report;
        }
        $manifest = ($this->manifestReader)($name);
        if ($manifest === null) {
            $report->add("{$name} has no extra.lasabro manifest: it is not a LASABRO plugin, nothing else was done", true);

            return $report;
        }
        $id = (string) $manifest['id'];
        foreach ([['migrate', '--force'], ['lasabro:plugin:discover']] as $args) {
            if (! $this->step($report, 'php artisan ' . implode(' ', $args), fn () => $this->packages->artisan($args))) {
                return $report;
            }
        }
        if ($activate) {
            $args = ['lasabro:plugin:activate', $id, '--with-dependencies', ...($adopt ? ['--adopt'] : [])];
            if (! $this->step($report, 'php artisan ' . implode(' ', $args), fn () => $this->packages->artisan($args))) {
                return $report;
            }
        }
        $frontend = $manifest['frontends']['react'] ?? null;
        if ($web && $frontend) {
            if (! $this->step($report, "npm install {$frontend}", fn () => $this->packages->add(PackageManager::NPM, (string) $frontend))
                || ! $this->step($report, 'npm run plugins:sync', fn () => $this->packages->webSync())) {
                return $report;
            }
        }
        $report->add($activate ? "{$id} installed and activated" : "{$id} installed (activate it with: php artisan lasabro:plugin:activate {$id})", true);

        return $report;
    }

    /** Deactivates (refused while another active plugin requires it), uninstalls, then removes the package. Data are deleted only with $purge. */
    public function remove(PluginManager $plugins, string $id, bool $purge = false, bool $web = false, ?\Closure $listener = null): InstallReport
    {
        $report = new InstallReport($listener);
        $manifest = $plugins->manifest($id);
        try {
            $plugins->deactivate($id);
            $plugins->uninstall($id, $purge);
        } catch (PluginException $e) {
            $report->add($e->getMessage(), false);

            return $report;
        }
        $report->add("{$id} deactivated and uninstalled" . ($purge ? ' (data deleted)' : ' (data kept)'), true);
        if (! $this->step($report, "composer remove {$manifest->package}", fn () => $this->packages->remove(PackageManager::COMPOSER, $manifest->package))) {
            return $report;
        }
        $frontend = $manifest->frontends['react'] ?? null;
        if ($web && $frontend) {
            if (! $this->step($report, "npm uninstall {$frontend}", fn () => $this->packages->remove(PackageManager::NPM, $frontend))
                || ! $this->step($report, 'npm run plugins:sync', fn () => $this->packages->webSync())) {
                return $report;
            }
        }
        $this->step($report, 'php artisan lasabro:plugin:discover', fn () => $this->packages->artisan(['lasabro:plugin:discover']));

        return $report;
    }

    /** @param callable():ProcessResult $work */
    private function step(InstallReport $report, string $label, callable $work): bool
    {
        $report->begin($label);
        try {
            $r = $work();
        } catch (PackageException $e) {
            $report->add($label, false, $e->getMessage());

            return false;
        }
        $report->add($label, $r->ok(), $r->output);

        return $r->ok();
    }
}
