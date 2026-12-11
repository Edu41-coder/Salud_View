<?php

namespace Modulos\HistoriaClinica\Services;

use App\Events\RecetaEmitida;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria;
use Modulos\HistoriaClinica\Models\AclaracionEnfermeria;
use Modulos\HistoriaClinica\Models\AtencionEnfermeria;
use Modulos\HistoriaClinica\Models\Consulta;

/**
 * Atención de enfermería (Etapa 18):
 *
 *   registrar → corregir (su autor, el mismo día) → aclarar (su autor, desde el día siguiente)
 *
 * Si los medicamentos aplicados salen de la farmacia del centro, se emite RecetaEmitida una
 * sola vez, al registrar: Farmacia la recibe como cualquier receta (si está activa) y no lee
 * las tablas de la historia. Por eso los medicamentos no se corrigen: se aclaran.
 */
class AtencionesEnfermeria
{
    /**
     * @param  array{motivo?: ?string, observaciones?: ?string, procedimientos?: list<string>, medicamentos?: list<array{medicamento: string, cantidad?: ?int, indicaciones?: ?string}>, pedir_farmacia?: bool}  $datos
     */
    public function registrar(Paciente $paciente, Personal $personal, array $datos): AtencionEnfermeria
    {
        $medicamentos = array_values($datos['medicamentos'] ?? []);

        $atencion = DB::transaction(function () use ($paciente, $personal, $datos, $medicamentos) {
            $atencion = AtencionEnfermeria::create([
                'centro_id' => $personal->centro_id,
                'paciente_id' => $paciente->id,
                'personal_id' => $personal->id,
                'atendida_en' => now(),
                'primera_vez' => ! AtencionEnfermeria::where('paciente_id', $paciente->id)
                    ->where('centro_id', $personal->centro_id)->whereYear('atendida_en', now()->year)->exists(),
            ]);

            $this->guardar($atencion, $datos);

            foreach ($medicamentos as $i => $m) {
                $atencion->medicamentos()->create([
                    'orden' => $i + 1,
                    'medicamento' => $m['medicamento'],
                    'cantidad' => $m['cantidad'] ?? null,
                    'indicaciones' => $m['indicaciones'] ?? null,
                ]);
            }

            if ($medicamentos !== [] && ($datos['pedir_farmacia'] ?? false)) {
                $atencion->update(['receta_emitida_en' => now()]);
            }

            return $atencion;
        });

        if ($atencion->receta_emitida_en !== null) {
            $items = $atencion->medicamentos()->get()->map(fn ($m) => [
                'id' => $m->id,
                'medicamento' => $m->medicamento,
                'codigo_liname' => null,
                'cantidad' => $m->cantidad,
                'indicaciones' => $m->indicaciones,
            ])->all();

            // La atención hace de receta y de «consulta» de origen: su id es único en la red.
            RecetaEmitida::dispatch($atencion->id, $atencion->id, $atencion->paciente_id, $atencion->personal_id, $atencion->centro_id, $items);
        }

        return $atencion;
    }

    /**
     * Corrige motivo, signos, procedimientos y observaciones. Solo su autor y el mismo día.
     *
     * @param  array<string, mixed>  $datos
     */
    public function corregir(AtencionEnfermeria $atencion, Personal $personal, array $datos): void
    {
        if ($atencion->estaCerrada() || ! $atencion->esDe($personal)) {
            throw ValidationException::withMessages(['motivo' => 'Solo su autor corrige una atención, y el mismo día. Después, agrega una aclaración.']);
        }

        DB::transaction(fn () => $this->guardar($atencion, $datos));
    }

    public function aclarar(AtencionEnfermeria $atencion, Personal $personal, string $texto): AclaracionEnfermeria
    {
        if (! $atencion->esDe($personal)) {
            throw ValidationException::withMessages(['texto' => 'Solo quien registró la atención la aclara.']);
        }

        return $atencion->aclaraciones()->create(['personal_id' => $personal->id, 'texto' => $texto]);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardar(AtencionEnfermeria $atencion, array $datos): void
    {
        $tipos = array_values(array_unique(array_map(
            fn ($t) => ProcedimientoEnfermeria::tryFrom((string) $t)?->value,
            $datos['procedimientos'] ?? [],
        )));

        if ($tipos === [] || in_array(null, $tipos, true)) {
            throw ValidationException::withMessages(['procedimientos' => 'Marca al menos un procedimiento de la lista.']);
        }

        $campos = [...Consulta::SIGNOS, 'motivo', 'observaciones'];
        $atencion->update(array_combine($campos, array_map(fn (string $c) => $datos[$c] ?? null, $campos)));

        $atencion->procedimientos()->delete();
        $atencion->procedimientos()->createMany(array_map(fn (string $t) => ['tipo' => $t], $tipos));
    }
}
