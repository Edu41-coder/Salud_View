<?php

use Illuminate\Support\Facades\Route;
use Modulos\Vacunas\Http\Controllers\ReporteController;
use Modulos\Vacunas\Http\Controllers\VacunaController;

/*
| Rutas web del módulo Vacunas (prefijo /vacunas, nombres vacunas.*, requieren sesión).
*/

Route::middleware('can:vacunas.acceder')->group(function () {
    Route::get('/', [VacunaController::class, 'inicio'])->name('inicio');
    Route::get('pacientes/{paciente}', [VacunaController::class, 'carnet'])->name('carnet');
    Route::post('pacientes/{paciente}/dosis', [VacunaController::class, 'store'])->name('dosis.store');
    Route::delete('dosis/{dosis}', [VacunaController::class, 'destroy'])->name('dosis.destroy');
});

Route::get('reporte', ReporteController::class)->middleware('can:vacunas.reportes')->name('reporte');
