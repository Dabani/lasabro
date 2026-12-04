<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Support\Extensions;
use Illuminate\Support\ServiceProvider;
use Lasabro\Portal\Console\ClientIdentityCreate;

/** Host wiring that stays until Lasabro.Core exists: foundation config, the portal rate limiter and the portal command. */
class CopsFoundationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Extensions::class);
        $this->mergeConfigFrom(__DIR__.'/../../config/cops.php', 'cops');
    }

    public function boot(): void
    {
        $this->commands([ClientIdentityCreate::class]);

        RateLimiter::for('portal', fn (Request $r) => Limit::perMinute(60)->by($r->user('client')?->getAuthIdentifier() ?: $r->ip()));
    }
}
