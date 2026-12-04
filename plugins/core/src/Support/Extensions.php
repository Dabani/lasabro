<?php

namespace Lasabro\Core\Support;

/**
 * Where plugins hand their contributions to the core: dashboard data, health checks, deadline checks, single-file storage.
 * A plugin registers from its service provider with
 *   $this->callAfterResolving(Extensions::class, fn (Extensions $e) => $e->register(Contract::class, $this->app->make(Impl::class)));
 * so nothing happens (and nothing breaks) when the core feature that would use it is absent.
 */
class Extensions
{
    /** @var array<string, array<int, object>> */
    private array $items = [];

    public function register(string $contract, object $implementation): void
    {
        $this->items[$contract][] = $implementation;
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @return array<int, T>
     */
    public function all(string $contract): array
    {
        return $this->items[$contract] ?? [];
    }
}
