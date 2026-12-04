<?php

namespace Lasabro\Reports\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Lasabro\Core\Models\LookupValue;

/**
 * Helpers shared by report providers: indicator and table builders, period buckets, lookup labels and localised report text. The using class needs a `$ctx` (OrganizationContext).
 */
trait BuildsReports
{
    private function median(array $v): ?float
    {
        if (! $v) {
            return null;
        }
        sort($v);
        $n = count($v);

        return round($n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2, 1);
    }

    private function kpi(string $key, int|float|null $value, ?string $unit = null, ?string $tone = null): array
    {
        return ['key' => $key, 'label' => $this->t("kpi.$key"), 'value' => $value, 'unit' => $unit, 'tone' => $tone ?? 'neutral'];
    }

    /** 'days' | 'hours' | 'percent' are translated; anything else (a currency code) is shown as is. */
    private function unit(string $u): string
    {
        return in_array($u, ['days', 'hours', 'percent'], true) ? $this->t("unit.$u") : $u;
    }

    /** Table with localised column headings. */
    private function table(array $columns, array $rows): array
    {
        return ['columns' => array_map(fn ($c) => ['key' => $c, 'label' => $this->t("col.$c")], $columns), 'rows' => $rows];
    }

    /** Weekly buckets up to 120 days, monthly beyond. */
    private function buckets(array $p): array
    {
        $g = $p['from']->diffInDays($p['to']) <= 120 ? 'week' : 'month';
        $cur = $g === 'week' ? $p['from']->startOfWeek() : $p['from']->startOfMonth();
        $keys = $labels = [];
        while ($cur->lte($p['to'])) {
            $k = $cur->toDateString();
            $keys[] = $k;
            $labels[$k] = $g === 'week' ? $cur->translatedFormat('d M') : $cur->translatedFormat('M Y');
            $cur = $g === 'week' ? $cur->addWeek() : $cur->addMonth();
        }

        return ['granularity' => $g, 'keys' => $keys, 'labels' => $labels];
    }

    private function bucketKey(CarbonImmutable $d, string $granularity): string
    {
        return ($granularity === 'week' ? $d->startOfWeek() : $d->startOfMonth())->toDateString();
    }

    /** @return array<string,int> */
    private function countByBucket(Collection $timestamps, array $b, array $p): array
    {
        $out = array_fill_keys($b['keys'], 0);
        foreach ($timestamps as $ts) {
            if (! $ts) {
                continue;
            }
            $k = $this->bucketKey(CarbonImmutable::instance($ts)->setTimezone($p['tz']), $b['granularity']);
            if (isset($out[$k])) {
                $out[$k]++;
            }
        }

        return $out;
    }

    /** id => [code, label, color, sort] for the lookup values used by a result set. */
    private function lookupMap(Collection $ids): array
    {
        $ids = $ids->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $lang = $this->langId();

        return LookupValue::with('translations')->whereIn('id', $ids)->get()
            ->mapWithKeys(fn ($v) => [$v->id => ['code' => $v->code, 'label' => $v->label($lang), 'color' => $v->color, 'sort' => $v->sort_order]])->all();
    }

    private function color(?string $c): string
    {
        return ($c ?: 'gray').'.6';
    }

    private function langId(): ?string
    {
        return request()->user()?->language_id;
    }

    private function timezone(): string
    {
        return $this->ctx->organization()?->timezone?->code ?: config('app.timezone');
    }

    private function t(string $key): string
    {
        return __("reports.$key");
    }

    /** Traffic-light tone for a count: good below $warnAt, warn from $warnAt, bad from $badAt. */
    private function tone(int|float $v, int $warnAt = 1, int $badAt = 5): string
    {
        return $v >= $badAt ? 'bad' : ($v >= $warnAt ? 'warn' : 'good');
    }
}
