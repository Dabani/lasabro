<?php

declare(strict_types=1);

namespace Lasabro\Framework\Packages;

/** Runs an external program. Implementations must pass the arguments as an array (never through a shell). */
interface ProcessRunner
{
    /** @param list<string> $argv program and arguments */
    public function run(array $argv, string $workingDirectory, int $timeoutSeconds): ProcessResult;
}
