<?php

namespace Lasabro\Clients;

use Lasabro\Clients\Services\ClientContext;
use Lasabro\Framework\PluginServiceProvider;

/**
 * Keeps the client context fresh per request and per queue job.
 */
class ClientsServiceProvider extends PluginServiceProvider
{
    protected function registerPlugin(): void
    {
        $this->app->scoped(ClientContext::class);
    }
}
