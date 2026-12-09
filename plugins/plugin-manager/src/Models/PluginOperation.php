<?php

namespace Lasabro\PluginManager\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** One package operation started from the Plugin Manager screen, and what it printed. */
class PluginOperation extends Model
{
    use HasUlids;

    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    /** An operation that has not finished after this long is considered abandoned (the worker died). */
    public const STALE_AFTER_MINUTES = 120;

    protected $table = 'lasabro_plugin_operations';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['options' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function scopeUnfinished(Builder $q): Builder
    {
        return $q->whereIn('status', [self::QUEUED, self::RUNNING]);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::SUCCEEDED, self::FAILED], true);
    }

    /** @return list<string> */
    public function lines(): array
    {
        return $this->log === null || $this->log === '' ? [] : explode("\n", $this->log);
    }

    /** Adds lines to the log, never growing it beyond ~200 KB. */
    public function appendLog(string ...$lines): void
    {
        $log = (string) $this->log;
        foreach ($lines as $line) {
            if (strlen($log) > 200_000) {
                $log .= ($log === '' ? '' : "\n") . '… the rest of the log was cut';
                break;
            }
            $log .= ($log === '' ? '' : "\n") . $line;
        }
        $this->log = $log;
        $this->save();
    }
}
