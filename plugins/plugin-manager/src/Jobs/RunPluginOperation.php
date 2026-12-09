<?php

namespace Lasabro\PluginManager\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Lasabro\Framework\Packages\InstallReport;
use Lasabro\Framework\Packages\PackageException;
use Lasabro\Framework\Packages\PackageManager;
use Lasabro\Framework\Packages\PluginInstaller;
use Lasabro\Framework\Plugin\PluginException;
use Lasabro\Framework\Plugin\PluginManager;
use Lasabro\PluginManager\Models\PluginOperation;
use Throwable;

/**
 * Runs a package operation (composer / npm / artisan) outside the web request and writes each step to the operation's log as it happens,
 * so the screen can follow it. Never runs twice: an installation that half-ran is not retried by itself.
 */
class RunPluginOperation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public string $operationId)
    {
    }

    public function handle(PluginInstaller $installer, PluginManager $plugins, PackageManager $packages): void
    {
        $op = PluginOperation::find($this->operationId);
        if ($op === null || $op->isFinished()) {
            return;
        }
        $op->update(['status' => PluginOperation::RUNNING, 'started_at' => now()]);
        $o = $op->options ?? [];
        $listener = function (array $e) use ($op): void {
            if ($e['event'] === 'begin') {
                $op->appendLog('▶ '.$e['label']);

                return;
            }
            $lines = [($e['ok'] ? '✔ ' : '✘ ').$e['label']];
            $output = trim((string) ($e['output'] ?? ''));
            if ($output !== '' && (! $e['ok'] || str_contains($e['label'], ' '))) {
                foreach (explode("\n", substr($output, -8000)) as $l) {
                    $lines[] = '    '.rtrim($l);
                }
            }
            $op->appendLog(...$lines);
        };
        try {
            @set_time_limit(0);
            if ($op->kind === 'audit') {
                $this->audit($op, $packages);

                return;
            }
            /** @var InstallReport $report */
            $report = $op->kind === 'remove'
                ? $installer->remove($plugins, $op->subject, (bool) ($o['purge'] ?? false), (bool) ($o['web'] ?? false), $listener)
                : $installer->install($op->subject, (bool) ($o['activate'] ?? false), (bool) ($o['adopt'] ?? false), (bool) ($o['web'] ?? false), $listener);
            $this->finish($op, $report->ok());
        } catch (PackageException|PluginException $e) {
            $op->appendLog('✘ '.$e->getMessage());
            $this->finish($op, false);
        }
    }

    /** `composer audit` / `npm audit`: the whole output goes to the log; a non-zero exit means vulnerabilities were reported. */
    private function audit(PluginOperation $op, PackageManager $packages): void
    {
        $op->appendLog('▶ '.$op->subject.' audit');
        $result = $packages->audit($op->subject);
        $output = trim($result->output);
        $op->appendLog(...array_map(fn (string $l) => '    '.rtrim($l), $output === '' ? ['(no output)'] : explode("\n", substr($output, -8000))));
        $op->appendLog($result->ok() ? '✔ no known vulnerability' : '✘ the audit reported problems');
        $this->finish($op, $result->ok());
    }

    public function failed(Throwable $e): void
    {
        $op = PluginOperation::find($this->operationId);
        if ($op !== null && ! $op->isFinished()) {
            $op->appendLog('✘ '.$e->getMessage());
            $this->finish($op, false);
        }
    }

    private function finish(PluginOperation $op, bool $ok): void
    {
        $op->appendLog($ok ? 'Finished: ok' : 'Finished with errors');
        $op->update(['status' => $ok ? PluginOperation::SUCCEEDED : PluginOperation::FAILED, 'finished_at' => now()]);
    }
}
