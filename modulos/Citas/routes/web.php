<?php

use Illuminate\Support\Facades\Route;

/*
| Rutas web del módulo Citas (prefijo /citas, nombres citas.*).
*/

Route::view('/', 'citas::inicio')->name('inicio');
