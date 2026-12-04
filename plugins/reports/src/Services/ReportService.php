<?php

namespace Lasabro\Reports\Services;

use Carbon\CarbonImmutable;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Reports\Services\ReportRegistry;

/**
 * Cross-module reports. The reports belong to the plugins that own the data: each registers a ReportProvider with ReportRegistry,
 * and this service lists, authorises and runs whatever is registered.
 *
 * Rules (developer guide, section 13.2):
 *  - every report is organization-scoped and permission-checked;
 *  - each report documents its formula, inclusion/exclusion, date basis, timezone and source tables (returned in `meta.method`);
 *  - aggregate output never contains incident details, internal case notes, record titles or personal data.
 *
 * Report text is localised on the server (lang/*\/reports.php). Aggregation is done in PHP over capped, column-limited
 * result sets (ROW_CAP) so it behaves the same on every database.
 */
class ReportService
{
    public const MAX_DAYS = 400;

    public const ROW_CAP = 20000;

    /** code => [module, icon, any-of permissions, snapshot?] of every registered report. */
    public static function definitions(): array
    {
        return app(ReportRegistry::class)->definitions();
    }

    public function __construct(private OrganizationContext $ctx, private ReportRegistry $registry) {}

    public function exists(string $code): bool
    {
        return isset(self::definitions()[$code]);
    }

    public function allowed(string $code): bool
    {
        $def = self::definitions()[$code] ?? null;
        if (! $def) {
            return false;
        }
        foreach ($def[2] as $perm) {
            if ($this->ctx->can($perm)) {
                return true;
            }
        }

        return false;
    }

    /** Reports the current user may open (the client groups them by module). */
    public function catalogue(): array
    {
        $out = [];
        foreach (self::definitions() as $code => [$module, $icon, , $snapshot]) {
            if (! $this->allowed($code)) {
                continue;
            }
            $out[] = ['code' => $code, 'module' => $module, 'module_label' => $this->t("module.$module"), 'icon' => $icon, 'snapshot' => $snapshot,
                'title' => $this->t("def.$code.title"), 'description' => $this->t("def.$code.description")];
        }

        return $out;
    }

    public function run(string $code, ?string $from, ?string $to): array
    {
        $tz = $this->timezone();
        $today = CarbonImmutable::now($tz)->startOfDay();
        $toD = $to ? CarbonImmutable::parse($to, $tz)->startOfDay() : $today;
        $fromD = $from ? CarbonImmutable::parse($from, $tz)->startOfDay() : $toD->subDays(89);
        if ($fromD->gt($toD)) {
            [$fromD, $toD] = [$toD, $fromD];
        }
        if ($fromD->diffInDays($toD) > self::MAX_DAYS) {
            $fromD = $toD->subDays(self::MAX_DAYS);
        }

        $p = [
            'tz' => $tz, 'today' => $today, 'from' => $fromD, 'to' => $toD,
            // Database timestamps are stored in the application timezone; convert the local period boundaries once.
            'fromDb' => $fromD->setTimezone(config('app.timezone')),
            'toDb' => $toD->endOfDay()->setTimezone(config('app.timezone')),
        ];

        $body = ($this->registry->providerFor($code) ?? abort(404))->build($code, $p);

        return [
            'meta' => [
                'code' => $code,
                'title' => $this->t("def.$code.title"),
                'description' => $this->t("def.$code.description"),
                'from' => $fromD->toDateString(), 'to' => $toD->toDateString(),
                'snapshot' => self::definitions()[$code][3], 'timezone' => $tz, 'generated_at' => now()->toIso8601String(),
                'method' => [
                    'formula' => $this->t("def.$code.formula"), 'inclusion' => $this->t("def.$code.inclusion"),
                    'date_basis' => $this->t("def.$code.date_basis"), 'sources' => $this->t("def.$code.sources"),
                ],
            ],
        ] + $body;
    }

    private function timezone(): string
    {
        return $this->ctx->organization()?->timezone?->code ?: config('app.timezone');
    }

    private function t(string $key): string
    {
        return __("reports.$key");
    }
}
