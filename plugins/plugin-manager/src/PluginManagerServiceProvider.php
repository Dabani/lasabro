<?php

namespace Lasabro\PluginManager;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Lasabro\Framework\PluginServiceProvider;

/**
 * Plugin Manager: routes, migrations, translations and the menu entry are loaded by the base class from this plugin's folders.
 * It manages the installation, so it can never be deactivated or uninstalled from its own screen.
 */
class PluginManagerServiceProvider extends PluginServiceProvider
{
    protected function bootPlugin(): void
    {
        // Starting an install or a removal is rare and heavy: six requests a minute per person is generous.
        RateLimiter::for('plugin-operations', fn (Request $r) => Limit::perMinute(6)->by($r->user()?->getAuthIdentifier() ?: $r->ip()));
    }
}
