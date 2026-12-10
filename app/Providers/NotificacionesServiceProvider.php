<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\Notificacion;
use App\Models\User;
use App\Notificaciones\CanalConfigurable;
use App\Notificaciones\Canales\CanalSimulado;
use App\Notificaciones\Canales\CanalSms;
use App\Notificaciones\Canales\CanalWhatsapp;
use App\Notificaciones\Notificador;
use App\Support\Diagnostico;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

/**
 * Avisos al paciente por SMS o WhatsApp (Etapa 14): canales que trae el sistema, la tarea
 * que vacía la cola, la pantalla de avisos y su revisión en salud:verificar. Los módulos
 * ponen sus avisos en la cola con el Notificador.
 */
class NotificacionesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Notificador::class, function () {
            $notificador = new Notificador;
            foreach ([new CanalSms, new CanalWhatsapp, new CanalSimulado] as $canal) {
                $notificador->registrar($canal);
            }

            return $notificador;
        });
    }

    public function boot(): void
    {
        // El administrador del centro ve los avisos de su centro; el central, todos.
        Gate::define('avisos.ver', fn (User $user) => $user->tieneRol(Rol::AdminCentral)
            || ($user->centro_id !== null && $user->tieneRol(Rol::AdminCentro)));

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('salud:avisos')
                ->everyMinute()
                ->when(fn () => $this->app->make(Notificador::class)->activos() !== [])
                ->withoutOverlapping();
        });

        $this->callAfterResolving(Diagnostico::class, fn (Diagnostico $diagnostico) => $diagnostico->registrar(
            fn () => $this->revisar($this->app->make(Notificador::class)),
        ));
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    private function revisar(Notificador $notificador): array
    {
        $activos = $notificador->activos();
        if ($activos === [] && $notificador->desconocidos() === []) {
            return [['Avisos por SMS o WhatsApp', Diagnostico::OK, 'Sin avisos (opcional)']];
        }

        $filas = [];
        foreach ($notificador->desconocidos() as $nombre) {
            $filas[] = ["Avisos: canal «{$nombre}»", Diagnostico::ERROR, 'No existe: revisa SALUD_NOTIFICACIONES (sms, whatsapp, simulado)'];
        }
        foreach ($activos as $nombre) {
            $canal = $notificador->canal($nombre);
            $falta = $canal instanceof CanalConfigurable ? $canal->faltaConfigurar() : null;
            $filas[] = match (true) {
                $falta !== null => ["Avisos: canal {$nombre}", Diagnostico::ERROR, "Falta {$falta}"],
                $canal instanceof CanalSimulado => ["Avisos: canal {$nombre}", $this->app->isProduction() ? Diagnostico::AVISO : Diagnostico::OK,
                    'No envía nada (solo para capacitación)'],
                default => ["Avisos: canal {$nombre}", Diagnostico::OK, 'Configurado (prueba con salud:avisos --prueba=7XXXXXXX)'],
            };
        }

        if (Schema::hasTable('notificaciones')) {
            $atrasados = Notificacion::where('estado', Notificacion::PENDIENTE)->where('enviar_desde', '<', now()->subHour())->count();
            $fallidos = Notificacion::where('estado', Notificacion::FALLIDA)->where('updated_at', '>=', now()->subDay())->count();
            $filas[] = ['Avisos en la cola', $atrasados > 0 || $fallidos > 0 ? Diagnostico::AVISO : Diagnostico::OK,
                $atrasados > 0 || $fallidos > 0 ? "{$atrasados} atrasados más de una hora, {$fallidos} no enviados en el último día" : 'Al día'];
        }

        return $filas;
    }
}
