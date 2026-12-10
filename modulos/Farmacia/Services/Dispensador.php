<?php

namespace Modulos\Farmacia\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modulos\Farmacia\Enums\EstadoReceta;
use Modulos\Farmacia\Enums\TipoMovimiento;
use Modulos\Farmacia\Models\Dispensacion;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Models\Medicamento;
use Modulos\Farmacia\Models\Receta;
use Modulos\Farmacia\Models\RecetaItem;

/**
 * Entrega de una receta al paciente. Saca de los lotes sin vencer, primero el que vence
 * antes (FEFO), y nunca de un lote vencido. Se puede entregar por partes.
 */
class Dispensador
{
    public function __construct(private readonly Inventario $inventario) {}

    /**
     * @param  array<string, array{medicamento_id?: string|null, cantidad?: int|string|null}>  $entregas  receta_item_id => qué y cuánto
     */
    public function dispensar(Receta $receta, array $entregas, ?User $usuario): Dispensacion
    {
        return DB::transaction(function () use ($receta, $entregas, $usuario) {
            $receta = Receta::lockForUpdate()->findOrFail($receta->id);
            if (! $receta->estado->abierta()) {
                throw ValidationException::withMessages(['receta' => 'Esta receta ya no está abierta.']);
            }

            $items = RecetaItem::where('receta_id', $receta->id)->get()->keyBy('id');
            $entregas = array_filter($entregas, fn ($e) => (int) ($e['cantidad'] ?? 0) > 0);
            if ($entregas === []) {
                throw ValidationException::withMessages(['entregas' => 'Indica la cantidad que entregas de al menos un medicamento.']);
            }

            $dispensacion = Dispensacion::create(['receta_id' => $receta->id, 'user_id' => $usuario?->getKey()]);

            foreach ($entregas as $itemId => $entrega) {
                $item = $items->get($itemId) ?? throw ValidationException::withMessages(['entregas' => 'Un medicamento no pertenece a esta receta.']);
                $cantidad = (int) $entrega['cantidad'];
                $medicamento = Medicamento::activos()->find($entrega['medicamento_id'] ?? $item->medicamento_id);

                if (! $medicamento) {
                    throw ValidationException::withMessages(["entregas.{$itemId}.medicamento_id" => "Elige del catálogo qué medicamento entregas por «{$item->medicamento_texto}»."]);
                }
                if ($item->faltante() !== null && $cantidad > $item->faltante()) {
                    throw ValidationException::withMessages(["entregas.{$itemId}.cantidad" => "De «{$item->medicamento_texto}» faltan entregar {$item->faltante()}."]);
                }

                $this->sacarDeLotes($receta->centro_id, $medicamento, $cantidad, $usuario, $dispensacion->id, $item->id);
                $item->update(['medicamento_id' => $medicamento->id, 'cantidad_entregada' => $item->cantidad_entregada + $cantidad]);
            }

            $completa = $items->every(fn (RecetaItem $item) => $item->completo());
            $receta->update(['estado' => $completa ? EstadoReceta::Completa : EstadoReceta::Parcial]);

            return $dispensacion;
        });
    }

    /**
     * Termina una receta sin entregar todo (p. ej. no hay stock y el paciente no volverá).
     */
    public function cerrar(Receta $receta): void
    {
        if (! $receta->estado->abierta()) {
            throw ValidationException::withMessages(['receta' => 'Esta receta ya no está abierta.']);
        }

        $receta->update(['estado' => EstadoReceta::Cerrada, 'cerrada_en' => now()]);
    }

    private function sacarDeLotes(string $centroId, Medicamento $medicamento, int $cantidad, ?User $usuario, string $dispensacionId, string $itemId): void
    {
        $lotes = Lote::where('centro_id', $centroId)->where('medicamento_id', $medicamento->id)->disponibles()->lockForUpdate()->get();
        $hay = (int) $lotes->sum('cantidad');

        if ($hay < $cantidad) {
            throw ValidationException::withMessages(['entregas' => "Stock insuficiente de {$medicamento->nombre}: hay {$hay} sin vencer."]);
        }

        foreach ($lotes as $lote) {
            if ($cantidad === 0) {
                break;
            }
            $sale = min($cantidad, $lote->cantidad);
            $this->inventario->mover($lote, TipoMovimiento::Dispensacion, -$sale, null, $usuario, $dispensacionId, $itemId);
            $cantidad -= $sale;
        }
    }
}
