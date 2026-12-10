<?php

namespace Modulos\Farmacia\Services;

use App\Events\RecetaEmitida;
use App\Models\Paciente;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modulos\Farmacia\Enums\EstadoReceta;
use Modulos\Farmacia\Enums\OrigenReceta;
use Modulos\Farmacia\Models\Medicamento;
use Modulos\Farmacia\Models\Receta;

/**
 * Recetas que llegan a la farmacia: de la historia clínica (evento RecetaEmitida) o en papel.
 */
class RecepcionRecetas
{
    public function desdeHistoria(RecetaEmitida $evento): ?Receta
    {
        if ($existente = Receta::where('receta_origen_id', $evento->recetaId)->first()) {
            return $existente;
        }

        try {
            return DB::transaction(function () use ($evento) {
                $receta = Receta::create([
                    'centro_id' => $evento->centroId,
                    'paciente_id' => $evento->pacienteId,
                    'origen' => OrigenReceta::Historia,
                    'receta_origen_id' => $evento->recetaId,
                    'prescriptor_id' => $evento->personalId,
                    'emitida_en' => now(),
                    'estado' => EstadoReceta::Pendiente,
                ]);

                foreach (array_values($evento->items) as $i => $item) {
                    $receta->items()->create([
                        'orden' => $i + 1,
                        'medicamento_texto' => mb_substr($item['medicamento'], 0, 150),
                        'medicamento_id' => $this->sugerir($item['medicamento'], $item['codigo_liname'] ?? null),
                        'cantidad_prescrita' => $item['cantidad'] ?? null,
                        'indicaciones' => $item['indicaciones'] ?? null,
                    ]);
                }

                return $receta;
            });
        } catch (UniqueConstraintViolationException) {
            return Receta::where('receta_origen_id', $evento->recetaId)->first(); // aviso repetido
        }
    }

    /**
     * Receta en papel que trae el paciente (de este u otro establecimiento).
     *
     * @param  list<array{medicamento_id: string, cantidad?: int|null, indicaciones?: string|null}>  $items
     */
    public function enPapel(Paciente $paciente, string $centroId, string $prescriptor, array $items): Receta
    {
        return DB::transaction(function () use ($paciente, $centroId, $prescriptor, $items) {
            $receta = Receta::create([
                'centro_id' => $centroId,
                'paciente_id' => $paciente->id,
                'origen' => OrigenReceta::Papel,
                'prescriptor_nombre' => $prescriptor,
                'emitida_en' => now(),
                'estado' => EstadoReceta::Pendiente,
            ]);

            $medicamentos = Medicamento::whereIn('id', array_column($items, 'medicamento_id'))->get()->keyBy('id');
            foreach (array_values($items) as $i => $item) {
                $receta->items()->create([
                    'orden' => $i + 1,
                    'medicamento_texto' => $medicamentos[$item['medicamento_id']]->nombre,
                    'medicamento_id' => $item['medicamento_id'],
                    'cantidad_prescrita' => $item['cantidad'] ?? null,
                    'indicaciones' => $item['indicaciones'] ?? null,
                ]);
            }

            return $receta;
        });
    }

    /**
     * Medicamento del catálogo que probablemente corresponde a lo recetado: por código
     * LINAME o porque el texto empieza con el nombre genérico (y, mejor, trae la concentración).
     * Quien entrega lo confirma o lo cambia.
     */
    public function sugerir(string $texto, ?string $codigoLiname = null): ?string
    {
        if ($codigoLiname && $id = Medicamento::activos()->where('codigo_liname', $codigoLiname)->value('id')) {
            return $id;
        }

        $normal = fn (?string $t) => Str::of((string) $t)->ascii()->lower()->replaceMatches('/\s+/', ' ')->trim()->value();
        $receta = $normal($texto);
        $mejor = null;
        $puntaje = 0;

        foreach (Medicamento::activos()->get(['id', 'nombre_generico', 'concentracion', 'forma_farmaceutica']) as $m) {
            $nombre = $normal($m->nombre_generico);
            if ($nombre === '' || ! str_starts_with($receta, $nombre)) {
                continue;
            }

            $concentracion = $normal($m->concentracion);
            $forma = $normal($m->forma_farmaceutica);
            $p = 1
                + ($concentracion !== '' && (str_contains($receta, $concentracion) || str_contains(str_replace(' ', '', $receta), str_replace(' ', '', $concentracion))) ? 2 : 0)
                + ($forma !== '' && str_contains($receta, $forma) ? 1 : 0);
            if ($p > $puntaje) {
                [$mejor, $puntaje] = [$m->id, $p];
            }
        }

        return $mejor;
    }
}
