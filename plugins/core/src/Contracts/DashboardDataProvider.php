<?php

namespace Lasabro\Core\Contracts;

/** A plugin that answers dashboard widgets (stat, chart or list codes). The widget rows themselves are seeded by the plugin. */
interface DashboardDataProvider
{
    /** @return array<int, string> the widget codes this provider answers */
    public function codes(): array;

    /** Data for one of its codes, in the shape the widget type expects. */
    public function data(string $code): mixed;
}
