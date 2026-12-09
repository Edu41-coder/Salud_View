<?php

use Illuminate\Support\Facades\Route;
use Modulos\Citas\Http\Controllers\PortalController;
use Modulos\Citas\Http\Middleware\PortalIdentificado;

/*
| Portal público del paciente (prefijo /ficha, nombres citas.portal.*). Solo existe en el
| servidor central: en un centro responde 404. Sin sesión de usuario del personal.
*/

Route::get('/', [PortalController::class, 'inicio'])->name('inicio');
Route::post('/', [PortalController::class, 'identificar'])->middleware('throttle:portal-identificar')->name('identificar');
Route::get('registro', [PortalController::class, 'registro'])->name('registro');
Route::post('registro', [PortalController::class, 'registrar'])->name('registrar');

Route::middleware(PortalIdentificado::class)->group(function () {
    Route::get('reservar', [PortalController::class, 'reservar'])->name('reservar');
    Route::get('confirmar', [PortalController::class, 'confirmar'])->name('confirmar');
    Route::post('confirmar', [PortalController::class, 'guardar'])->middleware('throttle:portal-reservar')->name('guardar');
    Route::get('mis-fichas', [PortalController::class, 'citas'])->name('citas');
    Route::get('mis-fichas/{cita}', [PortalController::class, 'comprobante'])->name('comprobante');
    Route::get('mis-fichas/{cita}/imagen', [PortalController::class, 'imagen'])->name('imagen');
    Route::post('mis-fichas/{cita}/cancelar', [PortalController::class, 'cancelar'])->name('cancelar');
});

Route::post('salir', [PortalController::class, 'salir'])->name('salir');
