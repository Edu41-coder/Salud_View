<?php

use Illuminate\Support\Facades\Route;
use Modulos\Farmacia\Http\Controllers\InicioController;
use Modulos\Farmacia\Http\Controllers\InventarioController;
use Modulos\Farmacia\Http\Controllers\MedicamentoController;
use Modulos\Farmacia\Http\Controllers\RecetaController;
use Modulos\Farmacia\Http\Controllers\ReporteController;

/*
| Rutas web del módulo Farmacia (prefijo /farmacia, nombres farmacia.*, requieren sesión y
| el permiso farmacia.operar: responsable de farmacia o administrador del centro).
*/

Route::get('/', InicioController::class)->name('inicio');

Route::get('recetas', [RecetaController::class, 'index'])->name('recetas.index');
Route::get('recetas/nueva', [RecetaController::class, 'create'])->name('recetas.create');
Route::post('recetas', [RecetaController::class, 'store'])->name('recetas.store');
Route::get('recetas/{receta}', [RecetaController::class, 'show'])->name('recetas.show');
Route::post('recetas/{receta}/entregar', [RecetaController::class, 'dispensar'])->name('recetas.dispensar');
Route::post('recetas/{receta}/cerrar', [RecetaController::class, 'cerrar'])->name('recetas.cerrar');

Route::get('existencias', [InventarioController::class, 'index'])->name('existencias.index');
Route::get('existencias/{medicamento}', [InventarioController::class, 'kardex'])->name('existencias.kardex');
Route::get('ingresos/nuevo', [InventarioController::class, 'crearIngreso'])->name('ingresos.create');
Route::post('ingresos', [InventarioController::class, 'guardarIngreso'])->name('ingresos.store');
Route::post('lotes/{lote}/ajuste', [InventarioController::class, 'ajustar'])->name('lotes.ajustar');

Route::get('reporte', ReporteController::class)->name('reporte');

Route::resource('medicamentos', MedicamentoController::class)->except(['show', 'destroy']);
