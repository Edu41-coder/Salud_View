<?php

namespace Modulos\Citas;

use App\Support\MenuModulos;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modulos\Citas\database\seeders\HorariosDemoSeeder;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Policies\HorarioPolicy;

/**
 * Módulo Citas: agenda, cupos por canal, ventanilla, cola de turnos y QR firmado.
 * Solo se carga si "citas" está en SALUD_MODULOS.
 */
class CitasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Datos de demostración del módulo (los ejecuta Database\Seeders\DemoSeeder).
        $this->app->tag([HorariosDemoSeeder::class], 'salud.seeders-demo');
    }

    public function boot(MenuModulos $menu): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'citas');

        Gate::policy(Horario::class, HorarioPolicy::class);

        Route::middleware(['web', 'auth'])
            ->prefix('citas')
            ->name('citas.')
            ->group(__DIR__.'/routes/web.php');

        $menu->registrar('citas', 'Citas', 'Horarios de atención, fichas, cola de turnos y QR.', 'citas.inicio');
    }
}
