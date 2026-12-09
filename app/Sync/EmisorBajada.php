<?php

namespace App\Sync;

use App\Models\Centro;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * En el central: lo que un centro tiene que descargar desde su último cursor.
 *
 * El cursor es la hora del central al empezar la consulta. Como una transacción puede
 * confirmarse un poco después de su updated_at, se vuelve a pedir un margen hacia atrás
 * (SOLAPE): lo repetido llega «igual» y no cambia nada.
 */
class EmisorBajada
{
    public const SOLAPE_SEGUNDOS = 120;

    public const LIMITE = 1000;

    public function __construct(
        private readonly RegistroSync $registro,
        private readonly ReceptorSync $receptor,
    ) {}

    /**
     * @return array{cambios: list<array{entidad: string, id: string, datos: array<string, mixed>, adjuntos: array<string, mixed>}>, cursor: string, hay_mas: bool}
     */
    public function cambios(Centro $centro, ?string $desde): array
    {
        $cursor = now()->format('Y-m-d H:i:s');
        $completo = $desde === null;
        $desde = $completo ? null : CarbonImmutable::parse($desde)->subSeconds(self::SOLAPE_SEGUNDOS)->format('Y-m-d H:i:s');

        $filas = [];      // entidad => [id => fila]
        $incluir = [];    // entidad => [id => true]
        $hayMas = false;

        foreach ($this->registro->todas() as $entidad) {
            if (! $entidad->baja) {
                continue;
            }

            $consulta = DB::table($entidad->tabla);
            ($entidad->baja)($consulta, $centro, $completo);
            if ($desde !== null) {
                $consulta->where('updated_at', '>=', $desde);
            }
            $resultado = $consulta->orderBy('updated_at')->orderBy('id')->limit(self::LIMITE + 1)->get();

            if ($resultado->count() > self::LIMITE) {
                $resultado = $resultado->take(self::LIMITE);
                $hayMas = true;
                $cursor = min($cursor, (string) $resultado->last()->updated_at);
            }

            foreach ($resultado as $fila) {
                $fila = (array) $fila;
                $filas[$entidad->nombre()][$fila['id']] = $fila;
                foreach ($entidad->incluir as $columna => $otra) {
                    if (! empty($fila[$columna])) {
                        $incluir[$otra][$fila[$columna]] = true;
                    }
                }
            }
        }

        // Registros relacionados (p. ej. el paciente de cada cita), aunque no hayan cambiado.
        foreach ($incluir as $nombre => $ids) {
            $tabla = $this->registro->get($nombre)->tabla;
            foreach (array_chunk(array_keys($ids), 500) as $grupo) {
                foreach (DB::table($tabla)->whereIn('id', $grupo)->get() as $fila) {
                    $filas[$nombre][$fila->id] ??= (array) $fila;
                }
            }
        }

        $cambios = [];
        foreach ($this->registro->todas() as $entidad) {
            foreach ($filas[$entidad->nombre()] ?? [] as $id => $fila) {
                $cambios[] = [
                    'entidad' => $entidad->nombre(),
                    'id' => (string) $id,
                    'datos' => $this->receptor->filtrar($entidad, $fila),
                    'adjuntos' => $entidad->adjuntar ? ($entidad->adjuntar)($fila) : [],
                ];
            }
        }

        return ['cambios' => $cambios, 'cursor' => $cursor, 'hay_mas' => $hayMas];
    }
}
