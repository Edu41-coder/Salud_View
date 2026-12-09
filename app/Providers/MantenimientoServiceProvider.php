<?php

namespace App\Providers;

use App\Support\Diagnostico;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

/**
 * Mantenimiento de la instalación: respaldo diario, latido del programador de tareas
 * (para saber si corre) y la revisión «salud:verificar».
 */
class MantenimientoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Diagnostico::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->call(fn () => Cache::forever(Diagnostico::LATIDO, now()->getTimestamp()))
                ->everyMinute()
                ->name('salud:latido');

            $schedule->command('salud:respaldo')
                ->dailyAt((string) config('salud.respaldo.hora'))
                ->when(fn () => filled(config('salud.respaldo.clave')))
                ->withoutOverlapping();
        });
    }
}
