<?php

declare(strict_types=1);

namespace Lasabro\Framework\Packages;

final class ProcessResult
{
    public function __construct(public readonly int $exitCode, public readonly string $output)
    {
    }

    public function ok(): bool
    {
        return $this->exitCode === 0;
    }
}
