<?php

use Illuminate\Support\Facades\Route;
use Modulos\Citas\Http\Controllers\AgendaController;
use Modulos\Citas\Http\Controllers\BloqueoController;
use Modulos\Citas\Http\Controllers\ConsultorioController;
use Modulos\Citas\Http\Controllers\ColaEnfermeriaController;
use Modulos\Citas\Http\Controllers\EncuestaController;
use Modulos\Citas\Http\Controllers\FeriadoController;
use Modulos\Citas\Http\Controllers\HorarioController;
use Modulos\Citas\Http\Controllers\MetricasController;
use Modulos\Citas\Http\Controllers\PantallaController;
use Modulos\Citas\Http\Controllers\QrController;
use Modulos\Citas\Http\Controllers\ReservaController;
use Modulos\Citas\Http\Controllers\VentanillaController;

/*
| Rutas web del módulo Citas (prefijo /citas, nombres citas.*, requieren sesión).
*/

Route::view('/', 'citas::inicio')->middleware('can:citas.acceder')->name('inicio');

Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
Route::post('agenda/generar', [AgendaController::class, 'generar'])->name('agenda.generar');

Route::resource('horarios', HorarioController::class)->except(['show']);
Route::resource('ausencias', BloqueoController::class)->only(['index', 'create', 'store', 'destroy'])
    ->parameters(['ausencias' => 'bloqueo'])->names('bloqueos');
Route::resource('feriados', FeriadoController::class)->only(['index', 'create', 'store', 'destroy']);

// Ventanilla de admisión.
Route::get('ventanilla', [VentanillaController::class, 'index'])->name('ventanilla.index');
Route::get('ventanilla/pacientes/{paciente}', [VentanillaController::class, 'paciente'])->name('ventanilla.paciente');
Route::post('ventanilla/pacientes/{paciente}/turno', [VentanillaController::class, 'emitir'])->name('ventanilla.emitir');
Route::get('turnos/{turno}', [VentanillaController::class, 'emitido'])->name('ventanilla.emitido');
Route::get('turnos/{turno}/ticket', [VentanillaController::class, 'ticket'])->name('ventanilla.ticket');
Route::post('turnos/{turno}/cancelar', [VentanillaController::class, 'cancelar'])->name('ventanilla.cancelar');

// Consultorio.
Route::get('consultorio', [ConsultorioController::class, 'index'])->name('consultorio.index');
Route::post('consultorio/llamar', [ConsultorioController::class, 'llamar'])->name('consultorio.llamar');
Route::post('consultorio/turnos/{turno}/{accion}', [ConsultorioController::class, 'accion'])
    ->whereIn('accion', ['volver-a-llamar', 'atender', 'finalizar', 'ausente'])
    ->name('consultorio.accion');

// Cola del día para enfermería (preconsulta): con nombres, solo para el personal.
Route::get('enfermeria', ColaEnfermeriaController::class)->name('enfermeria.index');

// Pantalla de turnos del pasillo (se actualiza sola, sin internet).
Route::get('pantalla', [PantallaController::class, 'index'])->name('pantalla.index');
Route::get('pantalla/estado', [PantallaController::class, 'estado'])->name('pantalla.estado');

// Citas con QR: validación en ventanilla (sin internet) y reservas para otro día.
Route::get('ventanilla/qr', [QrController::class, 'index'])->name('qr.index');
Route::post('ventanilla/qr', [QrController::class, 'validar'])->name('qr.validar');
Route::post('ventanilla/qr/canjear', [QrController::class, 'canjear'])->name('qr.canjear');

Route::get('reservas', [ReservaController::class, 'index'])->name('reservas.index');
Route::get('reservas/nueva/{paciente}', [ReservaController::class, 'create'])->name('reservas.create');
Route::post('reservas/nueva/{paciente}', [ReservaController::class, 'store'])->name('reservas.store');
Route::get('reservas/{cita}/comprobante', [ReservaController::class, 'comprobante'])->name('reservas.comprobante');
Route::post('reservas/{cita}/cancelar', [ReservaController::class, 'cancelar'])->name('reservas.cancelar');

// Piloto: encuesta de satisfacción (tablet de la sala de espera) e indicadores.
Route::get('encuesta', [EncuestaController::class, 'index'])->name('encuesta.index');
Route::post('encuesta', [EncuestaController::class, 'store'])->middleware('throttle:30,1')->name('encuesta.store');
Route::get('indicadores', [MetricasController::class, 'index'])->name('metricas.index');
Route::get('indicadores/csv', [MetricasController::class, 'csv'])->name('metricas.csv');
