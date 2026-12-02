<?php

namespace Lasabro\Framework\Console;

use Illuminate\Console\Command;
use Lasabro\Framework\Packages\PackageException;
use Lasabro\Framework\Packages\ProcessResult;

/** Shared behaviour of the lasabro:package:* commands: refusals are plain messages, process output is shown, the exit code is the process's. */
abstract class PackageCommand extends Command
{
    /** @param callable():ProcessResult $work */
    protected function runPackageCommand(callable $work): int
    {
        try {
            $result = $work();
        } catch (PackageException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return $this->show($result);
    }

    protected function show(ProcessResult $result): int
    {
        if ($result->output !== '') {
            $this->line($result->output);
        }
        if (! $result->ok()) {
            $this->error("Failed (exit code {$result->exitCode}).");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
