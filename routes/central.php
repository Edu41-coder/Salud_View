<?php

use App\Http\Controllers\InicioController;
use Illuminate\Support\Facades\Route;

/*
| Rutas del modo central (servidor en la nube).
*/

Route::get('/', InicioController::class)->middleware('auth')->name('inicio');
