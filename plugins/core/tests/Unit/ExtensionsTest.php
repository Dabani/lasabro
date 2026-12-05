<?php

namespace Tests\Unit;

use Lasabro\Core\Contracts\DashboardDataProvider;
use Lasabro\Core\Contracts\DeadlineCheck;
use Lasabro\Core\Support\Extensions;
use PHPUnit\Framework\TestCase;

/** The registry plugins use to hand dashboard data, health checks and deadline checks to the core. */
class ExtensionsTest extends TestCase
{
    private function deadline(int $sent): DeadlineCheck
    {
        return new class($sent) implements DeadlineCheck
        {
            public function __construct(private int $sent) {}

            public function run(): int { return $this->sent; }
        };
    }

    public function test_nothing_registered_returns_an_empty_list(): void
    {
        $this->assertSame([], (new Extensions)->all(DeadlineCheck::class));
    }

    public function test_implementations_come_back_in_registration_order_per_contract(): void
    {
        $e = new Extensions;
        $a = $this->deadline(1);
        $b = $this->deadline(2);
        $widgets = new class implements DashboardDataProvider
        {
            public function codes(): array { return ['stat_x']; }

            public function data(string $code): mixed { return 7; }
        };
        $e->register(DeadlineCheck::class, $a);
        $e->register(DashboardDataProvider::class, $widgets);
        $e->register(DeadlineCheck::class, $b);

        $this->assertSame([$a, $b], $e->all(DeadlineCheck::class));
        $this->assertSame([$widgets], $e->all(DashboardDataProvider::class));
        $this->assertSame(3, array_sum(array_map(fn (DeadlineCheck $c) => $c->run(), $e->all(DeadlineCheck::class))));
    }
}
