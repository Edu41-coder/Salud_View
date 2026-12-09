<?php

namespace App\Sync;

use App\Support\Salud;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * En el centro: envía al central lo pendiente en sync_outbox y descarga lo nuevo.
 * Si no hay conexión no pasa nada: lo pendiente queda para el próximo intento
 * (cada 2 minutos con el programador de tareas, o con «php artisan salud:sync»).
 */
class Sincronizador
{
    private const MAX_LOTES = 20;

    private const MAX_PAGINAS = 50;

    public function __construct(
        private readonly ClienteSync $cliente,
        private readonly RegistroSync $registro,
        private readonly ReceptorSync $receptor,
    ) {}

    /**
     * @return array{subida: array<string, mixed>, bajada: array<string, mixed>}
     */
    public function sincronizar(bool $completo = false): array
    {
        // Primero se sube: así lo que cambió aquí llega antes de recibir la versión del central.
        return ['subida' => $this->subir(), 'bajada' => $this->bajar($completo)];
    }

    /**
     * @return array<string, mixed>
     */
    public function subir(): array
    {
        $log = $this->iniciarLog('subida');

        try {
            for ($lote = 0; $lote < self::MAX_LOTES; $lote++) {
                $pendientes = $this->lotePendiente();
                if ($pendientes === []) {
                    break;
                }
                $this->enviarLote($pendientes, $log);
            }
            $log['exito'] = true;
        } catch (ConnectionException) {
            $log['mensaje'] = 'Sin conexión con el central.';
        } catch (RequestException $e) {
            $log['mensaje'] = 'El central respondió con error '.$e->response->status().'.';
        }

        return $this->cerrarLog($log);
    }

    /**
     * @return array<string, mixed>
     */
    public function bajar(bool $completo = false): array
    {
        $log = $this->iniciarLog('bajada');
        $desde = $completo ? null : DB::table('sync_log')->where('tipo', 'bajada')->where('exito', true)->whereNotNull('cursor')->latest('id')->value('cursor');

        try {
            for ($pagina = 0; $pagina < self::MAX_PAGINAS; $pagina++) {
                $respuesta = $this->cliente->bajar($desde);

                foreach ($respuesta['cambios'] as $cambio) {
                    if (! $this->registro->existe($cambio['entidad'])) {
                        $log['errores']++;

                        continue;
                    }
                    $resultado = $this->receptor->aplicar(
                        $this->registro->get($cambio['entidad']),
                        BandejaSync::GUARDAR,
                        $cambio['id'],
                        $cambio['datos'],
                        null,
                        Salud::MODO_CENTRAL,
                        $cambio['adjuntos'] ?? [],
                    );
                    $this->contar($log, $resultado['resultado'], 'recibidos');
                }

                $desde = $respuesta['cursor'];
                if (! $respuesta['hay_mas']) {
                    break;
                }
            }

            // Con errores no se avanza el cursor: se vuelve a pedir lo mismo la próxima vez.
            $log['exito'] = $log['errores'] === 0;
            $log['cursor'] = $log['exito'] ? $desde : null;
            if (! $log['exito']) {
                $log['mensaje'] = 'Algunos registros no se pudieron aplicar; se reintentará.';
            }
        } catch (ConnectionException) {
            $log['mensaje'] = 'Sin conexión con el central.';
        } catch (RequestException $e) {
            $log['mensaje'] = 'El central respondió con error '.$e->response->status().'.';
        }

        return $this->cerrarLog($log);
    }

    /**
     * Registros pendientes que ya pueden reintentarse, en orden de dependencias.
     *
     * @return list<object>
     */
    private function lotePendiente(): array
    {
        $pendientes = DB::table('sync_outbox')
            ->where(fn ($q) => $q->whereNull('proximo_intento')->orWhere('proximo_intento', '<=', now()))
            ->orderBy('id')
            ->limit(5000)
            ->get()
            ->filter(fn ($p) => $this->registro->existe($p->entidad))
            ->sortBy(fn ($p) => [$this->registro->get($p->entidad)->orden, $p->id])
            ->take((int) config('salud.sync.lote', 200));

        return $pendientes->values()->all();
    }

    /**
     * @param  list<object>  $pendientes
     * @param  array<string, mixed>  $log
     */
    private function enviarLote(array $pendientes, array &$log): void
    {
        $cambios = [];
        foreach ($pendientes as $p) {
            $entidad = $this->registro->get($p->entidad);
            $fila = $this->receptor->fila($entidad, $p->entidad_id);
            $base = DB::table($entidad->tabla)->where('id', $p->entidad_id)->value('sincronizado_en');
            $completa = $fila ? (array) DB::table($entidad->tabla)->where('id', $p->entidad_id)->first() : null;

            $cambios[] = [
                'entidad' => $p->entidad,
                'id' => $p->entidad_id,
                'operacion' => $fila ? $p->operacion : BandejaSync::ELIMINAR,
                'base' => $base,
                'datos' => $fila ?? [],
                'adjuntos' => $completa && $entidad->adjuntar ? ($entidad->adjuntar)($completa) : [],
            ];
        }

        $resultados = $this->cliente->subir($cambios);

        foreach ($pendientes as $i => $p) {
            $resultado = $resultados[$i] ?? ['resultado' => ReceptorSync::ERROR, 'error' => 'sin-respuesta'];
            $estado = $resultado['resultado'];
            $this->contar($log, $estado, 'enviados');

            if ($estado === ReceptorSync::ERROR || $estado === 'rechazado') {
                $this->posponer($p, (string) ($resultado['error'] ?? $estado));

                continue;
            }

            $entidad = $this->registro->get($p->entidad);
            if ($estado === ReceptorSync::CONFLICTO && ! empty($resultado['datos'])) {
                // El central se quedó con su versión: se adopta aquí.
                $this->receptor->forzar($entidad, $p->entidad_id, $resultado['datos']);
            } elseif (($cambios[$i]['datos']['updated_at'] ?? null) !== null) {
                // Versión acordada, salvo que el registro haya vuelto a cambiar mientras tanto.
                DB::table($entidad->tabla)
                    ->where('id', $p->entidad_id)
                    ->where('updated_at', $cambios[$i]['datos']['updated_at'])
                    ->update(['sincronizado_en' => $cambios[$i]['datos']['updated_at']]);
            }

            // Si cambió otra vez durante el envío (version distinta), la fila queda para la próxima.
            DB::table('sync_outbox')->where('id', $p->id)->where('version', $p->version)->delete();
        }
    }

    /**
     * Espera creciente: 1, 2, 4, 8… minutos, como máximo una hora.
     */
    private function posponer(object $pendiente, string $error): void
    {
        $intentos = $pendiente->intentos + 1;
        DB::table('sync_outbox')->where('id', $pendiente->id)->update([
            'intentos' => $intentos,
            'proximo_intento' => now()->addMinutes(min(2 ** ($intentos - 1), 60)),
            'ultimo_error' => mb_substr($error, 0, 120),
        ]);
    }

    /**
     * @param  array<string, mixed>  $log
     */
    private function contar(array &$log, string $resultado, string $campo): void
    {
        match ($resultado) {
            ReceptorSync::ERROR, 'rechazado' => $log['errores']++,
            ReceptorSync::CONFLICTO => $log['conflictos']++,
            default => $log[$campo]++,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function iniciarLog(string $tipo): array
    {
        return [
            'centro' => Salud::centro(), 'tipo' => $tipo, 'exito' => false, 'enviados' => 0, 'recibidos' => 0,
            'errores' => 0, 'conflictos' => 0, 'cursor' => null, 'mensaje' => null, 'inicio' => now(),
        ];
    }

    /**
     * @param  array<string, mixed>  $log
     * @return array<string, mixed>
     */
    private function cerrarLog(array $log): array
    {
        $log['fin'] = now();
        try {
            DB::table('sync_log')->insert($log);
        } catch (Throwable) {
            // El historial es informativo: un fallo al anotarlo no detiene la atención.
        }

        return $log;
    }
}
