<?php

namespace Lasabro\Framework\Support;

use Lasabro\Framework\Packages\ProcessResult;
use Lasabro\Framework\Packages\ProcessRunner;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/** Runs a program with Symfony Process: arguments as an array, no shell, a time limit, output captured. */
final class SymfonyProcessRunner implements ProcessRunner
{
    public function run(array $argv, string $workingDirectory, int $timeoutSeconds): ProcessResult
    {
        if (! is_dir($workingDirectory)) {
            return new ProcessResult(127, "Folder not found: {$workingDirectory}");
        }
        $process = new Process($argv, $workingDirectory, null, null, $timeoutSeconds);
        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            return new ProcessResult(124, "Timed out after {$timeoutSeconds} seconds.\n" . $process->getOutput() . $process->getErrorOutput());
        } catch (\Throwable $e) {
            return new ProcessResult(127, $e->getMessage());
        }

        return new ProcessResult((int) $process->getExitCode(), trim($process->getOutput() . "\n" . $process->getErrorOutput()));
    }
}
