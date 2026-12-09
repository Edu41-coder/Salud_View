<?php

namespace Modulos\Citas;

use App\Support\MenuModulos;
use App\Sync\RegistroSync;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modulos\Citas\Console\ClaveQr;
use Modulos\Citas\Console\GenerarCupos;
use Modulos\Citas\Console\LiberarCupos;
use Modulos\Citas\database\seeders\CitasDemoSeeder;
use Modulos\Citas\database\seeders\FeriadosSeeder;
use Modulos\Citas\database\seeders\HorariosDemoSeeder;
use Modulos\Citas\Models\Bloqueo;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Feriado;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Models\Turno;
use Modulos\Citas\Policies\BloqueoPolicy;
use Modulos\Citas\Policies\CitaPolicy;
use Modulos\Citas\Policies\CupoPolicy;
use Modulos\Citas\Policies\FeriadoPolicy;
use Modulos\Citas\Policies\HorarioPolicy;
use Modulos\Citas\Policies\TurnoPolicy;
use Modulos\Citas\Sync\EntidadesCitas;

/**
 * Módulo Citas: agenda, cupos por canal, ventanilla, cola de turnos y QR firmado.
 * Solo se carga si "citas" está en SALUD_MODULOS.
 */
class CitasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/citas.php', 'citas');

        // Datos base (también en producción) y de demostración del módulo.
        $this->app->tag([FeriadosSeeder::class], 'salud.seeders-base');
        $this->app->tag([HorariosDemoSeeder::class, CitasDemoSeeder::class], 'salud.seeders-demo');
    }

    public function boot(MenuModulos $menu, RegistroSync $sync): void
    {
        // Tablas del módulo que se sincronizan con el central.
        EntidadesCitas::registrar($sync);

        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'citas');

        Gate::policy(Horario::class, HorarioPolicy::class);
        Gate::policy(Cupo::class, CupoPolicy::class);
        Gate::policy(Bloqueo::class, BloqueoPolicy::class);
        Gate::policy(Feriado::class, FeriadoPolicy::class);
        Gate::policy(Turno::class, TurnoPolicy::class);
        Gate::policy(Cita::class, CitaPolicy::class);

        Route::middleware(['web', 'auth'])
            ->prefix('citas')
            ->name('citas.')
            ->group(__DIR__.'/routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([GenerarCupos::class, LiberarCupos::class, ClaveQr::class]);
        }

        // Tareas programadas (requieren "php artisan schedule:work" o el Programador de tareas de Windows).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('salud:generar-cupos')->dailyAt('00:30')->withoutOverlapping();
            $schedule->command('salud:liberar-cupos')->everyFiveMinutes()->withoutOverlapping();
        });

        $menu->registrar('citas', 'Citas', 'Ventanilla, citas con QR, consultorio, pantalla de turnos y agenda.', 'citas.inicio');
    }
}
