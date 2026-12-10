<?php

use Illuminate\Support\Facades\Route;
use Modulos\HistoriaClinica\Http\Controllers\Cie10Controller;
use Modulos\HistoriaClinica\Http\Controllers\ConsultaController;
use Modulos\HistoriaClinica\Http\Controllers\HistoriaController;

/*
| Rutas web del módulo Historia Clínica (prefijo /historia, nombres historia.*, requieren sesión).
*/

Route::get('/', [HistoriaController::class, 'inicio'])->name('inicio');
Route::get('pacientes/{paciente}', [HistoriaController::class, 'paciente'])->name('paciente');
Route::get('pacientes/{paciente}/antecedentes', [HistoriaController::class, 'editarAntecedentes'])->name('antecedentes.edit');
Route::put('pacientes/{paciente}/antecedentes', [HistoriaController::class, 'guardarAntecedentes'])->name('antecedentes.update');

Route::post('pacientes/{paciente}/consultas', [ConsultaController::class, 'store'])->name('consultas.store');
Route::get('consultas/{consulta}', [ConsultaController::class, 'show'])->name('consultas.show');
Route::get('consultas/{consulta}/editar', [ConsultaController::class, 'edit'])->name('consultas.edit');
Route::put('consultas/{consulta}', [ConsultaController::class, 'update'])->name('consultas.update');
Route::delete('consultas/{consulta}', [ConsultaController::class, 'destroy'])->name('consultas.destroy');
Route::post('consultas/{consulta}/aclaraciones', [ConsultaController::class, 'aclarar'])->name('consultas.aclarar');
Route::get('consultas/{consulta}/receta', [ConsultaController::class, 'receta'])->name('consultas.receta');

Route::get('cie10', Cie10Controller::class)->middleware('throttle:120,1')->name('cie10');
