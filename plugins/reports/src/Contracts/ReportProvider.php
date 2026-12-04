<?php

namespace Lasabro\Reports\Contracts;

use Lasabro\Reports\Services\ReportService;

/**
 * A plugin that owns reports. Register it with ReportRegistry from the plugin provider; the Reports plugin lists, authorises, runs and exports whatever is registered.
 */
interface ReportProvider
{
    /**
     * code => [module, icon, any-of permissions, snapshot?]. A snapshot report ignores the period (state "as of now").
     * Texts come from the `reports` translation group: def.<code>.title|description|formula|inclusion|date_basis|sources, module.<module>.
     *
     * @return array<string, array{0: string, 1: string, 2: array<int, string>, 3: bool}>
     */
    public function definitions(): array;

    /**
     * Build one report. $period holds tz, today, from, to (local days) and fromDb, toDb (the same boundaries in the database timezone).
     * Return kpis, charts and table, as ReportService documents.
     *
     * @param  array<string, mixed>  $period
     * @return array<string, mixed>
     */
    public function build(string $code, array $period): array;
}
