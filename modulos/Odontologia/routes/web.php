<?php

use Illuminate\Support\Facades\Route;
use Modulos\Odontologia\Http\Controllers\OdontologiaController;
use Modulos\Odontologia\Http\Controllers\ReporteController;

/*
| Rutas web del módulo Odontología (prefijo /odontologia, nombres odontologia.*, requieren sesión).
*/

Route::middleware('can:odontologia.acceder')->group(function () {
    Route::get('/', [OdontologiaController::class, 'inicio'])->name('inicio');
    Route::get('pacientes/{paciente}', [OdontologiaController::class, 'paciente'])->name('paciente');
    Route::get('pacientes/{paciente}/atenciones/nueva', [OdontologiaController::class, 'create'])->name('atenciones.create');
    Route::post('pacientes/{paciente}/atenciones', [OdontologiaController::class, 'store'])->name('atenciones.store');
    Route::get('atenciones/{atencion}', [OdontologiaController::class, 'show'])->name('atenciones.show');
    Route::get('atenciones/{atencion}/editar', [OdontologiaController::class, 'edit'])->name('atenciones.edit');
    Route::put('atenciones/{atencion}', [OdontologiaController::class, 'update'])->name('atenciones.update');
});

Route::get('reporte', ReporteController::class)->middleware('can:odontologia.reportes')->name('reporte');
