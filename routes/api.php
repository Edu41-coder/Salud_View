<?php

use App\Http\Controllers\Api\SyncController;
use App\Http\Middleware\SoloCentral;
use Illuminate\Support\Facades\Route;

/*
| API del servidor central (prefijo /api). Versionada: un cambio de protocolo crea /api/v2
| y /api/v1 sigue funcionando mientras haya centros que la usen.
*/

Route::prefix('v1/sync')
    ->middleware([SoloCentral::class, 'auth:sanctum', 'throttle:120,1'])
    ->group(function () {
        Route::post('subir', [SyncController::class, 'subir']);
        Route::get('bajar', [SyncController::class, 'bajar']);
    });
