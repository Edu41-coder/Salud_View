<?php

namespace Modulos\Referencias\Services;

use App\Support\Periodo;
use Modulos\Referencias\Models\Referencia;

/**
 * Referencias enviadas y recibidas por el centro (sin las anuladas). Solo cifras: por
 * prioridad, por establecimiento de destino y cuántas volvieron con contrarreferencia.
 */
class ReporteReferencias
{
    /** @return array<string, mixed> */
    public function cifras(string $centroId, Periodo $periodo): array
    {
        $base = fn () => Referencia::with(['destino', 'contrarreferencia'])->whereNull('anulada_en')->whereBetween('fecha', $periodo->rango());

        $enviadas = $base()->where('centro_id', $centroId)->get();
        $recibidas = $base()->where('centro_destino_id', $centroId)->get();

        $cuenta = fn ($lista, string $estado) => $lista->filter(fn (Referencia $r) => $r->estado() === $estado)->count();

        return [
            'enviadas' => [
                'total' => $enviadas->count(),
                'recibidas' => $cuenta($enviadas, Referencia::RECIBIDA),
                'respondidas' => $cuenta($enviadas, Referencia::RESPONDIDA),
                'por_prioridad' => $enviadas->countBy(fn (Referencia $r) => $r->prioridad->value)->all(),
                'por_destino' => $enviadas->countBy(fn (Referencia $r) => $r->nombreDestino())->all(),
            ],
            'recibidas' => [
                'total' => $recibidas->count(),
                'sin_llegar' => $cuenta($recibidas, Referencia::ENVIADA),
                'respondidas' => $cuenta($recibidas, Referencia::RESPONDIDA),
            ],
        ];
    }
}
