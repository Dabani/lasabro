<?php

namespace Lasabro\PluginManager\Support;

use Lasabro\PluginManager\Models\PluginOperation;

/** The JSON of an operation: its state and the log lines after the ones the screen already has. */
final class OperationPresenter
{
    /** @return array<string, mixed> */
    public static function row(PluginOperation $op, int $after = 0): array
    {
        $lines = $op->lines();

        return [
            'id' => $op->id, 'kind' => $op->kind, 'subject' => $op->subject, 'status' => $op->status, 'finished' => $op->isFinished(),
            'started_at' => $op->started_at?->toIso8601String(), 'finished_at' => $op->finished_at?->toIso8601String(), 'created_at' => $op->created_at?->toIso8601String(),
            'line_count' => count($lines), 'lines' => array_slice($lines, max(0, $after)),
        ];
    }
}
