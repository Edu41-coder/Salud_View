<?php

use Illuminate\Support\Facades\Route;
use Modulos\HistoriaClinica\Http\Controllers\AtencionEnfermeriaController;
use Modulos\HistoriaClinica\Http\Controllers\Cie10Controller;
use Modulos\HistoriaClinica\Http\Controllers\ConsultaController;
use Modulos\HistoriaClinica\Http\Controllers\CrecimientoController;
use Modulos\HistoriaClinica\Http\Controllers\EmbarazoController;
use Modulos\HistoriaClinica\Http\Controllers\HistoriaController;
use Modulos\HistoriaClinica\Http\Controllers\PreconsultaController;
use Modulos\HistoriaClinica\Http\Controllers\ReporteController;
use Modulos\HistoriaClinica\Http\Controllers\SeguimientoController;
use Modulos\HistoriaClinica\Http\Controllers\SuplementoController;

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

// Reportes para el SNIS (Etapa 10): profesionales y administrador del centro.
Route::middleware('can:historia.reportes')->prefix('reportes')->name('reportes.')->group(function () {
    Route::get('produccion', [ReporteController::class, 'produccion'])->name('produccion');
    Route::get('morbilidad', [ReporteController::class, 'morbilidad'])->name('morbilidad');
    Route::get('vigilancia', [ReporteController::class, 'vigilancia'])->name('vigilancia');
    Route::get('programas', [ReporteController::class, 'programas'])->name('programas');
    Route::get('enfermeria', [ReporteController::class, 'enfermeria'])->name('enfermeria');
});

// Etapa 12: preconsulta de enfermería, control prenatal y crecimiento (médicos y enfermería).
Route::get('pacientes/{paciente}/preconsulta', [PreconsultaController::class, 'create'])->name('preconsultas.create');
Route::post('pacientes/{paciente}/preconsulta', [PreconsultaController::class, 'store'])->name('preconsultas.store');

Route::get('pacientes/{paciente}/embarazos/nuevo', [EmbarazoController::class, 'create'])->name('embarazos.create');
Route::post('pacientes/{paciente}/embarazos', [EmbarazoController::class, 'store'])->name('embarazos.store');
Route::get('embarazos/{embarazo}', [EmbarazoController::class, 'show'])->name('embarazos.show');
Route::post('embarazos/{embarazo}/controles', [EmbarazoController::class, 'control'])->name('embarazos.control');
Route::post('embarazos/{embarazo}/cerrar', [EmbarazoController::class, 'cerrar'])->name('embarazos.cerrar');

Route::get('pacientes/{paciente}/crecimiento', [CrecimientoController::class, 'show'])->name('crecimiento');
Route::post('pacientes/{paciente}/crecimiento', [CrecimientoController::class, 'store'])->name('crecimiento.store');

// Etapa 18: atención de enfermería (curación, inyectable, nebulización…), sin médico.
Route::get('pacientes/{paciente}/enfermeria/nueva', [AtencionEnfermeriaController::class, 'create'])->name('enfermeria.create');
Route::post('pacientes/{paciente}/enfermeria', [AtencionEnfermeriaController::class, 'store'])->name('enfermeria.store');
Route::get('enfermeria/{atencion}', [AtencionEnfermeriaController::class, 'show'])->name('enfermeria.show');
Route::get('enfermeria/{atencion}/corregir', [AtencionEnfermeriaController::class, 'edit'])->name('enfermeria.edit');
Route::put('enfermeria/{atencion}', [AtencionEnfermeriaController::class, 'update'])->name('enfermeria.update');
Route::post('enfermeria/{atencion}/aclaraciones', [AtencionEnfermeriaController::class, 'aclarar'])->name('enfermeria.aclarar');

// Etapa 15: materno-infantil (exámenes, parto, puerperio, suplementos y seguimiento).
Route::post('embarazos/{embarazo}/examenes', [EmbarazoController::class, 'examen'])->name('embarazos.examen');
Route::post('embarazos/{embarazo}/parto', [EmbarazoController::class, 'parto'])->name('embarazos.parto');
Route::post('embarazos/{embarazo}/puerperio', [EmbarazoController::class, 'puerperio'])->name('embarazos.puerperio');
Route::get('pacientes/{paciente}/suplementos', [SuplementoController::class, 'show'])->name('suplementos');
Route::post('pacientes/{paciente}/suplementos', [SuplementoController::class, 'store'])->name('suplementos.store');
Route::get('seguimiento', SeguimientoController::class)->name('seguimiento');
