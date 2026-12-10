<?php

use Illuminate\Support\Facades\Route;
use Modulos\Referencias\Http\Controllers\ReferenciaController;
use Modulos\Referencias\Http\Controllers\ReporteController;

/*
| Rutas web del módulo Referencias (prefijo /referencias, nombres referencias.*, requieren sesión).
*/

Route::middleware('can:referencias.acceder')->group(function () {
    Route::get('/', [ReferenciaController::class, 'inicio'])->name('inicio');
    Route::get('pacientes/{paciente}/nueva', [ReferenciaController::class, 'create'])->name('create');
    Route::post('pacientes/{paciente}', [ReferenciaController::class, 'store'])->name('store');
    Route::get('{referencia}', [ReferenciaController::class, 'show'])->whereUuid('referencia')->name('show');
    Route::get('{referencia}/imprimir', [ReferenciaController::class, 'imprimir'])->whereUuid('referencia')->name('imprimir');
    Route::post('{referencia}/recibir', [ReferenciaController::class, 'recibir'])->whereUuid('referencia')->name('recibir');
    Route::post('{referencia}/contrarreferencia', [ReferenciaController::class, 'responder'])->whereUuid('referencia')->name('responder');
    Route::post('{referencia}/anular', [ReferenciaController::class, 'anular'])->whereUuid('referencia')->name('anular');
});

Route::get('reporte', ReporteController::class)->middleware('can:referencias.reportes')->name('reporte');
