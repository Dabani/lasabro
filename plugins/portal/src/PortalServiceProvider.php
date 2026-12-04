<?php

namespace Lasabro\Portal;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Lasabro\Framework\PluginServiceProvider;
use Lasabro\Portal\Console\ClientIdentityCreate;

/** Rate limits for the external portal (Guide 8.6) and the command that creates a client's portal identity. */
class PortalServiceProvider extends PluginServiceProvider
{
    protected array $commands = [ClientIdentityCreate::class];

    protected function bootPlugin(): void
    {
        RateLimiter::for('portal', fn (Request $r) => Limit::perMinute(60)->by($r->user('client')?->getAuthIdentifier() ?: $r->ip()));
        $key = fn (Request $r) => strtolower((string) $r->input('email')).'|'.$r->ip();
        RateLimiter::for('portal-auth', fn (Request $r) => [Limit::perMinute(10)->by($key($r))]);
        RateLimiter::for('portal-mfa', fn (Request $r) => [Limit::perMinute(5)->by(($r->user('client')?->getAuthIdentifier() ?: 'guest').'|'.$r->ip())]);
    }
}
