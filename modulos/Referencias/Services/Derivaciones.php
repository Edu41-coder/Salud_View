<?php

namespace Modulos\Referencias\Services;

use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modulos\Referencias\Models\Contrarreferencia;
use Modulos\Referencias\Models\Referencia;

/**
 * Ciclo de una referencia:
 *
 *   enviar (origen) → recibir (destino: el paciente llegó) → responder (contrarreferencia)
 *      └──→ anular (origen, antes de que la reciban)
 *
 * Si el destino no usa Salud View (hospital fuera de la red), la hoja se imprime y el
 * centro de origen registra la contrarreferencia en papel cuando vuelve.
 */
class Derivaciones
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function enviar(Paciente $paciente, Personal $personal, array $datos): Referencia
    {
        $destino = filled($datos['centro_destino_id'] ?? null) ? Centro::find($datos['centro_destino_id']) : null;
        if ($destino && ($destino->id === $personal->centro_id || ! $destino->activo)) {
            throw ValidationException::withMessages(['centro_destino_id' => 'Elige otro establecimiento activo de la red.']);
        }
        if (! $destino && blank($datos['destino_externo'] ?? null)) {
            throw ValidationException::withMessages(['centro_destino_id' => 'Indica a qué establecimiento se refiere al paciente.']);
        }
        if (! ($datos['consentimiento'] ?? false)) {
            throw ValidationException::withMessages(['consentimiento' => 'Hace falta el consentimiento del paciente para enviar la hoja de referencia.']);
        }

        return Referencia::create([
            ...array_intersect_key($datos, array_flip([
                'servicio_destino', 'prioridad', 'motivo', 'resumen', 'diagnostico_codigo', 'diagnostico', 'tratamiento',
                'presion_sistolica', 'presion_diastolica', 'frecuencia_cardiaca', 'frecuencia_respiratoria', 'temperatura', 'saturacion', 'peso',
            ])),
            'centro_id' => $personal->centro_id,
            'paciente_id' => $paciente->id,
            'personal_id' => $personal->id,
            'profesional' => self::firma($personal),
            'centro_destino_id' => $destino?->id,
            'destino_externo' => $destino ? null : $datos['destino_externo'],
            'diagnostico_codigo' => filled($datos['diagnostico_codigo'] ?? null) ? strtoupper(trim($datos['diagnostico_codigo'])) : null,
            'fecha' => now(),
            'consentimiento' => true,
        ]);
    }

    /** El paciente llegó al establecimiento de destino. */
    public function recibir(Referencia $referencia, Personal $personal): Contrarreferencia
    {
        $this->exigirDestino($referencia, $personal);

        return DB::transaction(function () use ($referencia, $personal) {
            $existente = Contrarreferencia::where('referencia_id', $referencia->id)->lockForUpdate()->first();

            return $existente ?? Contrarreferencia::create([
                'referencia_id' => $referencia->id,
                'centro_id' => $personal->centro_id,
                'personal_id' => $personal->id,
                'profesional' => self::firma($personal),
                'recibida_en' => now(),
            ]);
        });
    }

    /**
     * Contrarreferencia: la escribe el destino o, si el destino está fuera de la red, el
     * origen al recibir la respuesta en papel.
     *
     * @param  array{diagnostico_codigo?: ?string, diagnostico?: ?string, resumen?: ?string, indicaciones: string}  $datos
     */
    public function responder(Referencia $referencia, Personal $personal, array $datos): Contrarreferencia
    {
        if ($referencia->esExterna()) {
            $this->exigirOrigen($referencia, $personal);
            $contra = Contrarreferencia::firstOrCreate(['referencia_id' => $referencia->id], [
                'centro_id' => $personal->centro_id, 'personal_id' => $personal->id, 'profesional' => self::firma($personal), 'recibida_en' => now(),
            ]);
        } else {
            $contra = $this->recibir($referencia, $personal);
        }

        if ($contra->respondida_en !== null) {
            throw ValidationException::withMessages(['indicaciones' => 'Esta referencia ya tiene su contrarreferencia.']);
        }
        if ($contra->centro_id !== $personal->centro_id) {
            throw ValidationException::withMessages(['indicaciones' => 'La contrarreferencia la registra el establecimiento que recibió al paciente.']);
        }

        $contra->update([
            'diagnostico_codigo' => filled($datos['diagnostico_codigo'] ?? null) ? strtoupper(trim($datos['diagnostico_codigo'])) : null,
            'diagnostico' => $datos['diagnostico'] ?? null,
            'resumen' => $datos['resumen'] ?? null,
            'indicaciones' => $datos['indicaciones'],
            'personal_id' => $personal->id,
            'profesional' => self::firma($personal),
            'respondida_en' => now(),
        ]);

        return $contra;
    }

    public function anular(Referencia $referencia, Personal $personal): void
    {
        $this->exigirOrigen($referencia, $personal);
        if ($referencia->contrarreferencia()->exists()) {
            throw ValidationException::withMessages(['referencia' => 'El destino ya recibió al paciente: no se puede anular.']);
        }

        $referencia->update(['anulada_en' => now()]);
    }

    /** «Dra. Rosa Mamani Quispe · Mat. LP-7812» */
    public static function firma(Personal $personal): string
    {
        return mb_substr($personal->nombre_completo.($personal->matricula_profesional ? ' · Mat. '.$personal->matricula_profesional : ''), 0, 150);
    }

    private function exigirDestino(Referencia $referencia, Personal $personal): void
    {
        if ($referencia->anulada_en !== null || $referencia->centro_destino_id !== $personal->centro_id) {
            throw ValidationException::withMessages(['referencia' => 'Solo el establecimiento de destino registra la llegada del paciente.']);
        }
    }

    private function exigirOrigen(Referencia $referencia, Personal $personal): void
    {
        if ($referencia->anulada_en !== null || $referencia->centro_id !== $personal->centro_id) {
            throw ValidationException::withMessages(['referencia' => 'Solo el establecimiento que refirió puede hacerlo.']);
        }
    }
}
