<?php

namespace Lasabro\Core\Contracts;

/** A plugin that adds a component to GET /health/details. */
interface HealthContributor
{
    /** Key of the component in the "checks" object. */
    public function key(): string;

    /** @return array{ok: bool} plus any non-secret facts (ages, counts) */
    public function check(): array;
}
