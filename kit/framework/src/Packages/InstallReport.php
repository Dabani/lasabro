<?php

declare(strict_types=1);

namespace Lasabro\Framework\Packages;

/** What a multi-step install or removal did: every step with its outcome, stopping at the first failure. */
final class InstallReport
{
    /** @var list<array{label:string,ok:bool,output:string}> */
    private array $steps = [];

    public function add(string $label, bool $ok, string $output = ''): void
    {
        $this->steps[] = ['label' => $label, 'ok' => $ok, 'output' => $output];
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
