<?php

use Illuminate\Support\Facades\Route;
use Modulos\Citas\Http\Controllers\HorarioController;

/*
| Rutas web del módulo Citas (prefijo /citas, nombres citas.*, requieren sesión).
*/

Route::view('/', 'citas::inicio')->name('inicio');

Route::resource('horarios', HorarioController::class)->except(['show']);
