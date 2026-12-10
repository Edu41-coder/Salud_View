<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Cifra;
use App\Models\Consultorio;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Servicio;
use App\Models\User;
use App\Support\Salud;
use App\Sync\ClienteSync;
use App\Sync\EntidadSync;
use App\Sync\RegistroSync;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Sincronización con el central: tablas del núcleo, permisos y tareas programadas.
 * Cada módulo registra sus propias tablas en RegistroSync desde su ServiceProvider.
 *
 *   baja (central → centro): catálogo (centros, servicios)
 *   sube (centro → central): configuración del centro y pacientes
 */
class SyncServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RegistroSync::class);
    }

    public function boot(RegistroSync $registro): void
    {
        // El directorio de la red (Etapa 13): cada centro conoce a los demás, para referir
        // pacientes y para recibir sus vacunas. Son datos públicos del establecimiento.
        $registro->registrar(EntidadSync::para(Centro::class)->orden(10)->baja(fn ($q) => $q));
        $registro->registrar(EntidadSync::para(Servicio::class)->orden(10)
            ->baja(fn ($q) => $q));

        $registro->registrar(EntidadSync::para(CentroServicio::class)->orden(20)->sube());
        $registro->registrar(EntidadSync::para(Consultorio::class)->orden(20)->sube());
        // Las cuentas de usuario son de cada servidor: su id no viaja.
        $registro->registrar(EntidadSync::para(Personal::class)->orden(20)->sube()->excluir(['user_id']));
        $registro->registrar(EntidadSync::para(Paciente::class)->orden(30)->sube()->compartida());
        // Cifras de los reportes (solo números) para el consolidado municipal (Etapa 11).
        $registro->registrar(EntidadSync::para(Cifra::class)->orden(90)->sube());

        // Consolidado: el administrador central (todos los centros) o el responsable
        // municipal (los de su municipio). Solo en el central, que es donde llegan las cifras.
        Gate::define('consolidado.ver', fn (User $user) => Salud::esCentral() && ($user->tieneRol(Rol::AdminCentral)
            || ($user->tieneRol(Rol::Municipio) && filled($user->ambito_departamento) && filled($user->ambito_municipio))));

        // Panel de sincronización: el administrador del centro (local) o el central.
        Gate::define('verSincronizacion', fn (User $user) => Salud::esLocal()
            ? $user->centro_id !== null && $user->tieneRol(Rol::AdminCentro)
            : $user->tieneRol(Rol::AdminCentral));

        // En el centro: sincronizar cada 2 minutos y una vez completa por la noche.
        // Antes, calcular las cifras del consolidado (aunque no haya sincronización: quedan listas).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            if (Salud::esLocal()) {
                $schedule->command('salud:cifras')->dailyAt('22:15')->withoutOverlapping();
            }
            if (Salud::esLocal() && app(ClienteSync::class)->configurado()) {
                $schedule->command('salud:sync')->everyTwoMinutes()->withoutOverlapping();
                $schedule->command('salud:sync --completo')->dailyAt('22:30')->withoutOverlapping();
            }
        });
    }
}
