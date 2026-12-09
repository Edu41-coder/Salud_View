<?php

namespace Modulos\Citas\Services;

use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Models\Turno;

/**
 * Indicadores del día de un centro (o de un profesional).
 */
class IndicadoresDia
{
    /**
     * @return array{emitidos: int, en_espera: int, atendidos: int, ausentes: int, espera_promedio_min: ?int}
     */
    public function calcular(string $centroId, ?string $personalId = null): array
    {
        $turnos = Turno::delDia($centroId)
            ->when($personalId, fn ($q) => $q->where('personal_id', $personalId))
            ->where('estado', '!=', EstadoTurno::Cancelado)
            ->get(['estado', 'created_at', 'primer_llamado_en']);

        $esperas = $turnos->whereNotNull('primer_llamado_en')
            ->map(fn (Turno $t) => $t->created_at->diffInMinutes($t->primer_llamado_en));

        return [
            'emitidos' => $turnos->count(),
            'en_espera' => $turnos->where('estado', EstadoTurno::EnEspera)->count(),
            'atendidos' => $turnos->where('estado', EstadoTurno::Atendido)->count(),
            'ausentes' => $turnos->where('estado', EstadoTurno::Ausente)->count(),
            'espera_promedio_min' => $esperas->isEmpty() ? null : (int) round($esperas->avg()),
        ];
    }
}
