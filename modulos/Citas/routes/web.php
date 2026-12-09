<?php

use Illuminate\Support\Facades\Route;
use Modulos\Citas\Http\Controllers\AgendaController;
use Modulos\Citas\Http\Controllers\BloqueoController;
use Modulos\Citas\Http\Controllers\FeriadoController;
use Modulos\Citas\Http\Controllers\HorarioController;

/*
| Rutas web del módulo Citas (prefijo /citas, nombres citas.*, requieren sesión).
*/

Route::view('/', 'citas::inicio')->name('inicio');

Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
Route::post('agenda/generar', [AgendaController::class, 'generar'])->name('agenda.generar');

Route::resource('horarios', HorarioController::class)->except(['show']);
Route::resource('ausencias', BloqueoController::class)->only(['index', 'create', 'store', 'destroy'])
    ->parameters(['ausencias' => 'bloqueo'])->names('bloqueos');
Route::resource('feriados', FeriadoController::class)->only(['index', 'create', 'store', 'destroy']);
