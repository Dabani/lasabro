<?php

use App\Providers\AppServiceProvider;
use App\Providers\CopsFoundationServiceProvider;
use App\Providers\DatabaseServiceProvider;
use App\Providers\LasabroHostServiceProvider;
use Lasabro\Projects\ProjectsServiceProvider;

return [
    ProjectsServiceProvider::class,
    CopsFoundationServiceProvider::class,
    AppServiceProvider::class,
    DatabaseServiceProvider::class,
    LasabroHostServiceProvider::class,
];
