<?php

use App\Providers\AppServiceProvider;
use App\Providers\MantenimientoServiceProvider;
use App\Providers\ModulosServiceProvider;
use App\Providers\SyncServiceProvider;

return [
    AppServiceProvider::class,
    SyncServiceProvider::class,
    MantenimientoServiceProvider::class,
    ModulosServiceProvider::class,
];
