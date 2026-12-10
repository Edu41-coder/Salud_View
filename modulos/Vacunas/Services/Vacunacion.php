<?php

namespace Modulos\Vacunas\Services;

use App\Models\Paciente;
use App\Models\Personal;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Modulos\Vacunas\Models\Dosis;
use Modulos\Vacunas\Models\EsquemaDosis;

/**
 * Registrar y anular dosis.
 */
class Vacunacion
{
    /**
     * @param  array{vacuna: string, dosis: int|string, fecha: string, lote?: string|null, externa?: bool|string|null}  $datos
     */
    public function registrar(Paciente $paciente, Personal $personal, array $datos): Dosis
    {
        $esquema = EsquemaDosis::where('vacuna', $datos['vacuna'])->where('dosis', (int) $datos['dosis'])->first();
        if (! $esquema) {
            throw ValidationException::withMessages(['vacuna' => 'Esa vacuna o dosis no está en el esquema.']);
        }

        $fecha = CarbonImmutable::parse($datos['fecha']);
        if ($fecha->isFuture() || ($paciente->fecha_nacimiento && $fecha->lt($paciente->fecha_nacimiento))) {
            throw ValidationException::withMessages(['fecha' => 'La fecha tiene que estar entre el nacimiento y hoy.']);
        }

        // Las del esquema se aplican una vez; las de a demanda (influenza de adultos) se repiten.
        if (! $esquema->aDemanda() && Dosis::where('paciente_id', $paciente->id)->where('vacuna', $esquema->vacuna)->where('dosis', $esquema->dosis)->exists()) {
            throw ValidationException::withMessages(['dosis' => "La dosis {$esquema->etiqueta} de {$esquema->vacuna_nombre} ya está registrada."]);
        }

        return Dosis::create([
            'centro_id' => $personal->centro_id,
            'paciente_id' => $paciente->id,
            'personal_id' => $personal->id,
            'vacuna' => $esquema->vacuna,
            'dosis' => $esquema->dosis,
            'fecha' => $fecha,
            'lote' => filled($datos['lote'] ?? null) ? strtoupper(trim($datos['lote'])) : null,
            'externa' => (bool) ($datos['externa'] ?? false),
        ]);
    }

    /** Anula una dosis registrada por error (queda marcada, y el cambio viaja a los demás centros). */
    public function anular(Dosis $dosis): void
    {
        $dosis->delete();
    }
}
