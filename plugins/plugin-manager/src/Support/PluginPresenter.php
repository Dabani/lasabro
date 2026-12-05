<?php

namespace Lasabro\PluginManager\Support;

use Lasabro\Framework\Contracts\ResourceLedger;
use Lasabro\Framework\Contracts\StateStore;
use Lasabro\Framework\Plugin\ActivationReport;
use Lasabro\Framework\Plugin\DependencyResolver;
use Lasabro\Framework\Plugin\Manifest;
use Lasabro\Framework\Plugin\PluginManager;

/**
 * Turns the plugin engine's state into what the Plugin Manager screen shows: for every plugin its state, each requirement with its status
 * (the dependency notice, field by field), what requires it, and what the user may do right now with the reason when something is blocked.
 */
final class PluginPresenter
{
    /** The plugin that manages the others: it must stay active, or nobody could switch anything on again. */
    public const SELF = 'Lasabro.PluginManager';

    /** The foundation every other plugin requires: it can be neither switched off nor removed from the screen. */
    public const CORE = 'Lasabro.Core';

    /** Plugins the screen never lets anyone switch off or remove. */
    public static function isProtected(string $id): bool
    {
        return $id === self::SELF || $id === self::CORE;
    }

    /** Translation key of the refusal for a protected plugin. */
    public static function lockKey(string $id): string
    {
        return $id === self::CORE ? 'plugins.core_locked' : 'plugins.self_locked';
    }

    public function __construct(private readonly PluginManager $plugins, private readonly StateStore $states, private readonly ResourceLedger $ledger)
    {
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        $resolver = $this->plugins->resolver();
        $rows = [];
        foreach ($this->plugins->status() as $row) {
            $rows[] = $row['state'] === 'provided' ? $this->provided($row) : $this->row($this->plugins->manifest($row['id']), $row['state'], $resolver);
        }

        return $rows;
    }

    /** @return array<string,mixed> */
    public function detail(string $id): array
    {
        $manifest = $this->plugins->manifest($id);
        $resolver = $this->plugins->resolver();
        $state = $this->states->all()[$id] ?? null;
        $row = $this->row($manifest, $state === null ? 'not installed' : ($state->active ? 'active' : 'inactive'), $resolver);
        $row['history'] = $this->states->events($id, 20);
        $row['resources'] = [];
        foreach ($manifest->declares as $type) {
            $row['resources'][$type] = $this->ledger->codes($id, $type);
        }
        $row['path'] = $manifest->path;
        $row['installed_at'] = $state?->installedAt;
        $row['activated_at'] = $state?->activatedAt;

        return $row;
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function provided(array $row): array
    {
        return [
            'id' => $row['id'], 'title' => $row['id'], 'tier' => 'platform', 'version' => $row['version'], 'package' => null, 'state' => 'provided',
            'requires' => [], 'required_by' => [], 'suggests' => [], 'frontends' => [], 'declares' => [], 'notice' => 'Provided by the host application until it is extracted into its own plugin.',
            'protected' => true, 'can' => ['install' => false, 'activate' => false, 'deactivate' => false, 'uninstall' => false, 'remove' => false], 'blocked' => [],
        ];
    }

    /** @return array<string,mixed> */
    private function row(Manifest $m, string $state, DependencyResolver $resolver): array
    {
        $report = $resolver->activationReport($m->id);
        $problems = [];
        foreach ($report->problems as $p) {
            $problems[$p['plugin']] = $p;
        }
        $requires = [];
        foreach ($m->requires as $dep => $constraint) {
            $p = $problems[$dep] ?? null;
            $requires[] = ['id' => $dep, 'constraint' => $constraint, 'status' => $p['kind'] ?? 'ok', 'found' => $p['found'] ?? null];
        }
        $activeUsers = $resolver->activeDependents($m->id);
        $installedUsers = $resolver->installedDependents($m->id);
        $self = self::isProtected($m->id);
        $blocked = [];

        $canActivate = $state === 'inactive' || $state === 'not installed';
        if ($canActivate && ! $report->ok()) {
            $blocked['activate'] = $report->message();
        }
        $canDeactivate = $state === 'active' && ! $self;
        if ($state === 'active' && $self) {
            $blocked['deactivate'] = $m->id === self::CORE ? 'Lasabro.Core is the foundation of every plugin and cannot be switched off.' : 'The Plugin Manager cannot be switched off from its own screen.';
        } elseif ($canDeactivate && $activeUsers) {
            $blocked['deactivate'] = "{$m->id} is required by active " . implode(', ', $activeUsers) . '. Use "with dependents" to switch them off too.';
        }
        $canUninstall = $state === 'inactive' && ! $self;
        if ($canUninstall && $installedUsers) {
            $blocked['uninstall'] = 'Installed plugins still require it: ' . implode(', ', $installedUsers) . '.';
        }

        return [
            'id' => $m->id, 'title' => $m->title, 'tier' => $m->tier, 'version' => $m->version, 'package' => $m->package, 'state' => str_replace(' ', '_', $state),
            'requires' => $requires, 'required_by' => $resolver->dependentsOf($m->id), 'suggests' => $m->suggests, 'frontends' => $m->frontends, 'declares' => $m->declares,
            'notice' => $resolver->notice($m->id), 'protected' => $self,
            'can' => [
                'install' => $state === 'not installed',
                'activate' => $canActivate && ! isset($blocked['activate']),
                'deactivate' => $canDeactivate && ! isset($blocked['deactivate']),
                'uninstall' => $canUninstall && ! isset($blocked['uninstall']),
                'remove' => ! $self && $state !== 'active',
            ],
            'blocked' => $blocked,
            'can_activate_with_dependencies' => $canActivate && $report->ok() === false && $report->problemsOfKind(ActivationReport::MISSING) === [] && $report->problemsOfKind(ActivationReport::VERSION) === [],
            'can_deactivate_with_dependents' => $canDeactivate && $activeUsers !== [],
        ];
    }
}
