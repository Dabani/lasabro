<?php

declare(strict_types=1);

namespace Lasabro\Framework\Packages;

/**
 * What a multi-step install or removal did: every step with its outcome, stopping at the first failure.
 *
 * A caller that wants to follow the operation while it runs passes a listener. It is called with
 *   ['event' => 'begin', 'label' => ...]                        just before a step starts, and
 *   ['event' => 'end', 'label' => ..., 'ok' => ..., 'output' => ...]  when it has finished.
 * The listener can never break the operation: whatever it throws is ignored.
 */
final class InstallReport
{
    /** @var list<array{label:string,ok:bool,output:string}> */
    private array $steps = [];

    public function __construct(private readonly ?\Closure $listener = null)
    {
    }

    public function begin(string $label): void
    {
        $this->notify(['event' => 'begin', 'label' => $label]);
    }

    public function add(string $label, bool $ok, string $output = ''): void
    {
        $this->steps[] = ['label' => $label, 'ok' => $ok, 'output' => $output];
        $this->notify(['event' => 'end', 'label' => $label, 'ok' => $ok, 'output' => $output]);
    }

    /** @param array<string,mixed> $event */
    private function notify(array $event): void
    {
        if ($this->listener === null) {
            return;
        }
        try {
            ($this->listener)($event);
        } catch (\Throwable) {
            // following the operation is optional; it must never stop the operation itself
        }
    }

    public function ok(): bool
    {
        foreach ($this->steps as $s) {
            if (! $s['ok']) {
                return false;
            }
        }

        return true;
    }

    /** @return list<array{label:string,ok:bool,output:string}> */
    public function steps(): array
    {
        return $this->steps;
    }
}
