<?php

namespace Modulos\HistoriaClinica\Services;

use App\Models\Paciente;
use App\Models\Personal;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Models\Preconsulta;

/**
 * Preconsulta de enfermería (Etapa 12): signos que se toman antes de la consulta y que
 * pasan solos a la consulta del médico ese mismo día.
 */
class Preconsultas
{
    /**
     * @param  array<string, mixed>  $datos  Signos vitales y nota
     */
    public function registrar(Paciente $paciente, Personal $personal, array $datos): Preconsulta
    {
        return Preconsulta::create([
            'centro_id' => $personal->centro_id,
            'paciente_id' => $paciente->id,
            'personal_id' => $personal->id,
            'tomada_en' => now(),
            ...array_intersect_key($datos, array_flip([...Consulta::SIGNOS, 'nota'])),
        ]);
    }

    /** ¿Ya se tomó hoy la preconsulta de este paciente en el centro? */
    public function tomadaHoy(string $pacienteId, string $centroId): bool
    {
        return Preconsulta::where('paciente_id', $pacienteId)->where('centro_id', $centroId)
            ->whereDate('tomada_en', today())->exists();
    }

    /** La última preconsulta de hoy del paciente en el centro que todavía no pasó a una consulta. */
    public function pendiente(string $pacienteId, string $centroId): ?Preconsulta
    {
        return Preconsulta::with('personal')
            ->where('paciente_id', $pacienteId)
            ->where('centro_id', $centroId)
            ->whereNull('consulta_id')
            ->whereDate('tomada_en', today())
            ->latest('tomada_en')
            ->first();
    }

    /**
     * Copia a la consulta (si es un borrador) los signos de la preconsulta pendiente que la
     * consulta todavía no tenga, y las vincula.
     */
    public function aplicar(Consulta $consulta): ?Preconsulta
    {
        if ($consulta->estaCerrada() || Preconsulta::where('consulta_id', $consulta->id)->exists()) {
            return null;
        }

        $preconsulta = $this->pendiente($consulta->paciente_id, $consulta->centro_id);
        if (! $preconsulta) {
            return null;
        }

        $signos = [];
        foreach (Consulta::SIGNOS as $campo) {
            if ($consulta->{$campo} === null && $preconsulta->{$campo} !== null) {
                $signos[$campo] = $preconsulta->{$campo};
            }
        }

        if ($signos !== []) {
            $consulta->update($signos);
        }
        $preconsulta->update(['consulta_id' => $consulta->id]);

        return $preconsulta;
    }
}
