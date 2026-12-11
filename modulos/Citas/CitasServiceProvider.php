<?php

namespace Modulos\Citas;

use App\Enums\Rol;
use App\Http\Middleware\SoloCentral;
use App\Models\User;
use App\Notificaciones\Notificador;
use App\Support\Diagnostico;
use App\Support\MenuModulos;
use App\Support\Reportes;
use App\Support\Salud;
use App\Sync\RegistroSync;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modulos\Citas\Console\ClaveQr;
use Modulos\Citas\Console\GenerarCupos;
use Modulos\Citas\Console\LiberarCupos;
use Modulos\Citas\Console\RecordarCitas;
use Modulos\Citas\database\seeders\CitasDemoSeeder;
use Modulos\Citas\database\seeders\FeriadosSeeder;
use Modulos\Citas\database\seeders\HorariosDemoSeeder;
use Modulos\Citas\Enums\EstadoCita;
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
use Modulos\Citas\Services\AvisosCitas;
use Modulos\Citas\Support\PantallasCitas;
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

    public function boot(MenuModulos $menu, RegistroSync $sync, Reportes $reportes, Notificador $notificador): void
    {
        // Avisos al paciente (Etapa 14): nombres para la pantalla de avisos y, al cancelar
        // una cita, se cancela lo que todavía no salió.
        $notificador->registrarTipo(AvisosCitas::CONFIRMACION, 'Ficha en línea confirmada');
        $notificador->registrarTipo(AvisosCitas::RECORDATORIO, 'Recordatorio de ficha (día anterior)');
        $notificador->registrarTipo(AvisosCitas::TURNO, 'Su turno se acerca');
        Cita::updated(function (Cita $cita) {
            if ($cita->wasChanged('estado') && $cita->estado === EstadoCita::Cancelada) {
                app(AvisosCitas::class)->cancelar($cita);
            }
        });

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

        // Entrar al módulo: quien puede abrir al menos una de sus pantallas.
        Gate::define('citas.acceder', fn (User $user) => PantallasCitas::para($user) !== []);

        // Indicadores del piloto: el administrador de su centro, o el central de cualquiera.
        Gate::define('citas.metricas', fn (User $user) => $user->tieneRol(Rol::AdminCentral)
            || ($user->tieneRol(Rol::AdminCentro) && $user->centro_id !== null));

        // Revisión de la instalación (salud:verificar): la clave de los QR del centro.
        $this->callAfterResolving(Diagnostico::class, fn (Diagnostico $diagnostico) => $diagnostico->registrar(fn () => Salud::esLocal()
            ? [['Clave de los QR', filled(config('citas.qr.clave')) ? Diagnostico::OK : Diagnostico::ERROR,
                filled(config('citas.qr.clave')) ? 'Configurada' : 'Falta SALUD_QR_KEY: php artisan salud:qr-clave']]
            : []));

        Route::middleware(['web', 'auth'])
            ->prefix('citas')
            ->name('citas.')
            ->group(__DIR__.'/routes/web.php');

        // Portal público del paciente (reserva en línea). SoloCentral: 404 en los centros.
        Route::middleware(['web', SoloCentral::class, 'throttle:portal'])
            ->prefix('ficha')
            ->name('citas.portal.')
            ->group(__DIR__.'/routes/portal.php');
        $this->limitesDelPortal();

        if ($this->app->runningInConsole()) {
            $this->commands([GenerarCupos::class, LiberarCupos::class, ClaveQr::class, RecordarCitas::class]);
        }

        // Tareas programadas (requieren "php artisan schedule:work" o el Programador de tareas de Windows).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('salud:generar-cupos')->dailyAt('00:30')->withoutOverlapping();
            $schedule->command('salud:liberar-cupos')->everyFiveMinutes()->withoutOverlapping();
            $schedule->command('salud:recordar-citas')->hourly()
                ->when(fn () => app(Notificador::class)->activos() !== [])->withoutOverlapping();
        });

        $reportes->registrar('citas.indicadores', 'Citas', 'Indicadores de atención', 'Fichas emitidas y atendidas, espera, inasistencias, canales y satisfacción.', 'citas.metricas.index', 'citas.metricas');

        $menu->registrar('citas', 'Citas', 'Ventanilla, citas con QR, consultorio, pantalla de turnos y agenda.', 'citas.inicio', 'citas.acceder');
    }

    /**
     * Límites por conexión del portal. Son generosos porque en Bolivia muchos celulares
     * salen a internet por la misma IP del operador; el límite fino va por carnet
     * (PortalController) y por paciente (fichas pendientes).
     */
    private function limitesDelPortal(): void
    {
        RateLimiter::for('portal', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('portal-identificar', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('portal-reservar', fn (Request $request) => Limit::perHour(30)->by($request->ip()));
    }
}
