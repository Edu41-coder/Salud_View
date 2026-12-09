<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Centro;
use App\Sync\BandejaSync;
use App\Sync\EmisorBajada;
use App\Sync\EntidadSync;
use App\Sync\ReceptorSync;
use App\Sync\RegistroSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * API de sincronización del central (/api/v1/sync). Cada centro se autentica con su
 * token (Sanctum) y solo puede escribir y leer lo suyo.
 */
class SyncController extends Controller
{
    public function __construct(private readonly RegistroSync $registro) {}

    public function subir(Request $request, ReceptorSync $receptor): JsonResponse
    {
        $centro = $this->centro($request);
        $datos = $request->validate([
            'cambios' => ['present', 'array', 'max:'.max(1, (int) config('salud.sync.lote', 200))],
            'cambios.*.entidad' => ['required', 'string'],
            'cambios.*.id' => ['required', 'uuid'],
            'cambios.*.operacion' => ['required', Rule::in([BandejaSync::GUARDAR, BandejaSync::ELIMINAR])],
            'cambios.*.base' => ['nullable', 'string', 'max:30'],
            'cambios.*.datos' => ['present', 'array'],
            'cambios.*.adjuntos' => ['nullable', 'array'],
        ]);

        $log = ['enviados' => 0, 'errores' => 0, 'conflictos' => 0, 'inicio' => now()];
        $resultados = [];

        foreach ($datos['cambios'] as $cambio) {
            $motivo = $this->rechazo($cambio, $centro);
            if ($motivo !== null) {
                $resultados[] = ['resultado' => 'rechazado', 'error' => $motivo];
                $log['errores']++;

                continue;
            }

            $resultado = $receptor->aplicar(
                $this->registro->get($cambio['entidad']),
                $cambio['operacion'],
                $cambio['id'],
                $cambio['datos'],
                $cambio['base'] ?? null,
                $centro->codigo,
                $cambio['adjuntos'] ?? [],
            );
            $resultados[] = $resultado;
            match ($resultado['resultado']) {
                ReceptorSync::ERROR => $log['errores']++,
                ReceptorSync::CONFLICTO => $log['conflictos']++,
                default => $log['enviados']++,
            };
        }

        $this->anotar($centro, 'subida', $log + ['recibidos' => 0]);

        return response()->json(['resultados' => $resultados]);
    }

    public function bajar(Request $request, EmisorBajada $emisor): JsonResponse
    {
        $centro = $this->centro($request);
        $datos = $request->validate(['desde' => ['nullable', 'date_format:Y-m-d H:i:s']]);

        $respuesta = $emisor->cambios($centro, $datos['desde'] ?? null);
        $this->anotar($centro, 'bajada', [
            'enviados' => count($respuesta['cambios']), 'recibidos' => 0, 'errores' => 0, 'conflictos' => 0,
            'cursor' => $respuesta['cursor'], 'inicio' => now(),
        ]);

        return response()->json($respuesta);
    }

    private function centro(Request $request): Centro
    {
        $centro = $request->user();
        abort_unless($centro instanceof Centro && $centro->activo && $request->user()->tokenCan('sync'), 403);

        return $centro;
    }

    /**
     * Un centro solo puede enviar entidades que suben y registros de su propio centro.
     *
     * @param  array<string, mixed>  $cambio
     */
    private function rechazo(array $cambio, Centro $centro): ?string
    {
        if (! $this->registro->existe($cambio['entidad']) || ! $this->registro->get($cambio['entidad'])->sube) {
            return 'entidad-no-permitida';
        }

        $entidad = $this->registro->get($cambio['entidad']);
        if ($entidad->compartida) {
            return $cambio['operacion'] === BandejaSync::ELIMINAR ? 'operacion-no-permitida' : null;
        }

        if ($cambio['operacion'] === BandejaSync::GUARDAR && ($cambio['datos']['centro_id'] ?? null) !== $centro->id) {
            return 'otro-centro';
        }

        return $this->esDeOtroCentro($entidad, $cambio['id'], $centro) ? 'otro-centro' : null;
    }

    private function esDeOtroCentro(EntidadSync $entidad, string $id, Centro $centro): bool
    {
        $actual = DB::table($entidad->tabla)->where('id', $id)->value('centro_id');

        return $actual !== null && $actual !== $centro->id;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function anotar(Centro $centro, string $tipo, array $datos): void
    {
        DB::table('sync_log')->insert($datos + ['centro' => $centro->codigo, 'tipo' => $tipo, 'exito' => true, 'fin' => now()]);
    }
}
