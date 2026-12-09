<?php

use App\Http\Controllers\InicioController;
use Illuminate\Support\Facades\Route;

/*
| Rutas del modo local (servidor dentro del centro de salud).
*/

Route::get('/', InicioController::class)->middleware('auth')->name('inicio');
