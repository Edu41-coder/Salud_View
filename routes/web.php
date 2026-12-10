<?php

use App\Http\Controllers\Admin\CentroController;
use App\Http\Controllers\Admin\ServicioController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\AvisoController;
use App\Http\Controllers\CentroServicioController;
use App\Http\Controllers\ConsolidadoController;
use App\Http\Controllers\ConsultorioController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\SincronizacionController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\SoloCentral;
use Illuminate\Support\Facades\Route;

/*
| Rutas comunes a los dos modos (central y local).
| Las rutas propias de cada modo están en routes/central.php y routes/local.php;
| las de cada módulo, en modulos/<Nombre>/routes/.
*/

Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [SesionController::class, 'create'])->name('login');
    Route::post('/ingresar', [SesionController::class, 'store'])->middleware('throttle:20,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/salir', [SesionController::class, 'destroy'])->name('logout');

    // Administración central: catálogo nacional.
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('centros', CentroController::class)->except(['show', 'destroy'])
            ->parameters(['centros' => 'centro']);
        Route::resource('servicios', ServicioController::class)->except(['show', 'destroy']);
    });

    // Administración del centro.
    Route::resource('servicios-del-centro', CentroServicioController::class)->except(['show', 'destroy'])
        ->parameters(['servicios-del-centro' => 'centroServicio'])->names('centro-servicios');
    Route::resource('consultorios', ConsultorioController::class)->except(['show']);
    Route::resource('personal', PersonalController::class)->except(['show', 'destroy'])
        ->parameters(['personal' => 'personal']);
    Route::resource('usuarios', UsuarioController::class)->except(['show', 'destroy'])
        ->parameters(['usuarios' => 'usuario']);

    // Pacientes (compartidos entre centros y módulos).
    Route::resource('pacientes', PacienteController::class)->except(['destroy']);

    // Reportes que aportan los módulos activos.
    Route::get('reportes', ReporteController::class)->name('reportes.index');

    // Consolidado municipal (Etapa 11): solo en el central, donde llegan las cifras de los centros.
    Route::middleware(SoloCentral::class)->prefix('consolidado')->name('consolidado.')->group(function () {
        Route::get('/', [ConsolidadoController::class, 'index'])->name('index');
        Route::get('{reporte}', [ConsolidadoController::class, 'show'])->where('reporte', '[a-z]+\.[a-z]+')->name('show');
    });

    // Sincronización con el central.
    Route::get('avisos', AvisoController::class)->name('avisos.index');
    Route::get('sincronizacion', [SincronizacionController::class, 'index'])->name('sincronizacion.index');
    Route::post('sincronizacion', [SincronizacionController::class, 'sincronizar'])->name('sincronizacion.sincronizar');
    Route::post('sincronizacion/conflictos/{conflicto}', [SincronizacionController::class, 'revisar'])->whereNumber('conflicto')->name('sincronizacion.revisar');
});
