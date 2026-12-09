<?php

namespace Modulos\Citas;

use App\Support\MenuModulos;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo Citas: agenda, cupos por canal, ventanilla, cola de turnos y QR firmado.
 * Solo se carga si "citas" está en SALUD_MODULOS.
 */
class CitasServiceProvider extends ServiceProvider
{
    public function boot(MenuModulos $menu): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'citas');

        Route::middleware('web')
            ->prefix('citas')
            ->name('citas.')
            ->group(__DIR__.'/routes/web.php');

        $menu->registrar('citas', 'Citas', 'Agenda, fichas, cola de turnos y QR.', 'citas.inicio');
    }
}
