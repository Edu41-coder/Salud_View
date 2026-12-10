<?php

namespace App\Notificaciones;

use App\Models\Notificacion;
use App\Models\Paciente;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;

/**
 * Avisos al paciente por SMS, WhatsApp u otro canal (Etapa 14).
 *
 * Los módulos ponen el aviso en la cola con avisar(); la tarea «salud:avisos» los envía
 * cada minuto con procesar(). Así un corte de internet o un canal caído nunca detienen la
 * atención: el aviso espera y se reintenta. Reglas:
 *
 *  - Solo a pacientes que aceptaron los avisos y tienen un celular válido.
 *  - Una clave por aviso (p. ej. «cita-recordatorio:<id>»): repetir avisar() no duplica.
 *  - Fuera del horario (config salud.avisos.horario) el aviso espera a la mañana.
 *  - Se prueba con los canales activos en orden (SALUD_NOTIFICACIONES=whatsapp,sms: primero
 *    WhatsApp y, si falla, SMS); sale por el primero que funciona.
 *  - El texto lo arma el módulo: breve y sin nombres, documentos ni datos clínicos.
 *  - Nunca se escriben el celular ni el texto en los logs; se borran de la cola al enviar.
 */
class Notificador
{
    /** Minutos de espera después de cada intento fallido. */
    public const ESPERAS = [1, 5, 15, 60, 180];

    /** @var array<string, CanalNotificacion> */
    private array $canales = [];

    /** @var array<string, string> tipo => etiqueta */
    private array $tipos = [];

    public function registrar(CanalNotificacion $canal): void
    {
        $this->canales[$canal->nombre()] = $canal;
    }

    /** Nombre legible de un tipo de aviso, para la pantalla de avisos. */
    public function registrarTipo(string $tipo, string $etiqueta): void
    {
        $this->tipos[$tipo] = $etiqueta;
    }

    public function etiqueta(string $tipo): string
    {
        return $this->tipos[$tipo] ?? $tipo;
    }

    /** @return list<string> Canales registrados y activos, en el orden de SALUD_NOTIFICACIONES. */
    public function activos(): array
    {
        return array_values(array_filter(
            (array) config('salud.notificaciones'),
            fn (string $nombre) => isset($this->canales[$nombre]),
        ));
    }

    /** @return list<string> Nombres de SALUD_NOTIFICACIONES que no corresponden a ningún canal. */
    public function desconocidos(): array
    {
        return array_values(array_diff((array) config('salud.notificaciones'), array_keys($this->canales)));
    }

    public function canal(string $nombre): ?CanalNotificacion
    {
        return $this->canales[$nombre] ?? null;
    }

    /**
     * Pone un aviso en la cola. Devuelve null si no corresponde: sin canales activos, el
     * paciente no aceptó o no tiene celular, el aviso ya venció o ya estaba en la cola.
     */
    public function avisar(
        Paciente $paciente,
        string $tipo,
        string $clave,
        string $texto,
        ?CarbonInterface $vence = null,
        ?string $centroId = null,
    ): ?Notificacion {
        $celular = Celular::internacional($paciente->celular);
        if ($this->activos() === [] || ! $paciente->acepta_avisos || $celular === null) {
            return null;
        }
        if ($vence !== null && $vence->isPast()) {
            return null;
        }
        if (mb_strlen($texto) > 320) {
            throw new LogicException("El aviso {$tipo} es demasiado largo para un SMS.");
        }

        try {
            return Notificacion::create([
                'centro_id' => $centroId,
                'tipo' => $tipo,
                'clave' => $clave,
                'celular' => $celular,
                'texto' => $texto,
                'estado' => Notificacion::PENDIENTE,
                'enviar_desde' => $this->dentroDelHorario(CarbonImmutable::now()),
                'vence_en' => $vence,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null; // ya estaba en la cola o ya salió
        }
    }

    /** Cancela un aviso que todavía no salió (p. ej. la cita se canceló). */
    public function cancelar(string $clave): void
    {
        Notificacion::where('clave', $clave)->where('estado', Notificacion::PENDIENTE)->get()
            ->each(fn (Notificacion $n) => $n->cerrar(Notificacion::CANCELADA));
    }

    /**
     * Envía los avisos que ya pueden salir.
     *
     * @return array{enviadas: int, reintentos: int, fallidas: int, vencidas: int}
     */
    public function procesar(int $limite = 100): array
    {
        $resultado = ['enviadas' => 0, 'reintentos' => 0, 'fallidas' => 0, 'vencidas' => 0];
        $canales = $this->activos();
        $ahora = CarbonImmutable::now();

        if ($canales === [] || $this->dentroDelHorario($ahora)->greaterThan($ahora)) {
            return $resultado;
        }

        $pendientes = Notificacion::where('estado', Notificacion::PENDIENTE)
            ->where('enviar_desde', '<=', $ahora)
            ->orderBy('enviar_desde')
            ->limit($limite)
            ->get();

        foreach ($pendientes as $notificacion) {
            if ($notificacion->vence_en?->isPast()) {
                $notificacion->cerrar(Notificacion::VENCIDA);
                $resultado['vencidas']++;

                continue;
            }

            $error = null;
            foreach ($canales as $nombre) {
                try {
                    $this->canales[$nombre]->enviar(new Aviso($notificacion->celular, $notificacion->texto));
                    $notificacion->cerrar(Notificacion::ENVIADA, ['canal' => $nombre, 'enviada_en' => now(), 'intentos' => $notificacion->intentos + 1, 'error' => null]);
                    $resultado['enviadas']++;

                    continue 2;
                } catch (Throwable $e) {
                    $error = self::codigoError($e);
                    // Solo el canal y el tipo de error: el mensaje podría contener el teléfono.
                    Log::warning('Aviso no enviado', ['canal' => $nombre, 'error' => $error]);
                }
            }

            $intentos = $notificacion->intentos + 1;
            if ($intentos > count(self::ESPERAS)) {
                $notificacion->cerrar(Notificacion::FALLIDA, ['intentos' => $intentos, 'error' => $error]);
                $resultado['fallidas']++;
            } else {
                $notificacion->update([
                    'intentos' => $intentos,
                    'error' => $error,
                    'enviar_desde' => $this->dentroDelHorario($ahora->addMinutes(self::ESPERAS[$intentos - 1])),
                ]);
                $resultado['reintentos']++;
            }
        }

        return $resultado;
    }

    /** La misma hora si está dentro del horario de avisos; si no, el próximo inicio. */
    public function dentroDelHorario(CarbonImmutable $momento): CarbonImmutable
    {
        [$desde, $hasta] = config('salud.avisos.horario', ['08:00', '20:00']);
        $inicio = $momento->setTimeFromTimeString($desde);
        $fin = $momento->setTimeFromTimeString($hasta);

        return match (true) {
            $momento->lessThan($inicio) => $inicio,
            $momento->greaterThanOrEqualTo($fin) => $inicio->addDay(),
            default => $momento,
        };
    }

    /** «http-401», «ConnectionException»: sin el mensaje, que puede traer el número. */
    public static function codigoError(Throwable $e): string
    {
        return $e instanceof RequestException ? 'http-'.$e->response->status() : mb_substr(class_basename($e), 0, 60);
    }
}
