<?php

namespace Lasabro\Clients;

use Lasabro\Clients\Http\Middleware\ResolveClientContext;
use Lasabro\Clients\Services\ClientContext;
use Lasabro\Framework\PluginServiceProvider;

/**
 * Keeps the client context fresh per request and per queue job and defines the `client.context` route middleware.
 */
class ClientsServiceProvider extends PluginServiceProvider
{
    protected function registerPlugin(): void
    {
        $this->app->scoped(ClientContext::class);
    }

    protected function bootPlugin(): void
    {
        $this->app['router']->aliasMiddleware('client.context', ResolveClientContext::class);
    }
}
