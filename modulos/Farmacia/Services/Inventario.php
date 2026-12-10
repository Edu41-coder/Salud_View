<?php

namespace Modulos\Farmacia\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modulos\Farmacia\Enums\TipoMovimiento;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Models\Medicamento;
use Modulos\Farmacia\Models\Movimiento;

/**
 * Existencias de la farmacia del centro. Todo cambio de saldo pasa por aquí y queda en el
 * kárdex (far_movimientos) con quién lo hizo y el saldo resultante del lote.
 */
class Inventario
{
    /**
     * Ingreso de medicamentos (p. ej. una nota de remisión de la CEASS), una fila por lote.
     *
     * @param  list<array{medicamento_id: string, numero: string, vencimiento: string, cantidad: int}>  $filas
     */
    public function ingresar(string $centroId, string $documento, array $filas, ?User $usuario): int
    {
        return DB::transaction(function () use ($centroId, $documento, $filas, $usuario) {
            foreach ($filas as $fila) {
                $numero = strtoupper(trim($fila['numero']));
                $lote = Lote::where(['centro_id' => $centroId, 'medicamento_id' => $fila['medicamento_id'], 'numero' => $numero])
                    ->whereDate('vencimiento', $fila['vencimiento'])
                    ->lockForUpdate()
                    ->first()
                    ?? Lote::create([
                        'centro_id' => $centroId, 'medicamento_id' => $fila['medicamento_id'],
                        'numero' => $numero, 'vencimiento' => $fila['vencimiento'], 'cantidad' => 0,
                    ]);

                $this->mover($lote, TipoMovimiento::Ingreso, (int) $fila['cantidad'], $documento, $usuario);
            }

            return count($filas);
        });
    }

    /**
     * Inventario físico: el lote queda con la cantidad contada.
     */
    public function ajustar(Lote $lote, int $contada, string $motivo, ?User $usuario): void
    {
        DB::transaction(function () use ($lote, $contada, $motivo, $usuario) {
            $lote = Lote::lockForUpdate()->findOrFail($lote->id);
            $diferencia = $contada - $lote->cantidad;

            if ($diferencia === 0) {
                throw ValidationException::withMessages(['cantidad' => "El lote ya tiene {$contada}: no hay nada que ajustar."]);
            }

            $this->mover($lote, TipoMovimiento::Ajuste, $diferencia, $motivo, $usuario);
        });
    }

    /**
     * Retiro de un lote (vencido, dañado, roto…).
     */
    public function darDeBaja(Lote $lote, int $cantidad, string $motivo, ?User $usuario): void
    {
        DB::transaction(function () use ($lote, $cantidad, $motivo, $usuario) {
            $lote = Lote::lockForUpdate()->findOrFail($lote->id);

            if ($cantidad > $lote->cantidad) {
                throw ValidationException::withMessages(['cantidad' => "El lote solo tiene {$lote->cantidad}."]);
            }

            $this->mover($lote, TipoMovimiento::Baja, -$cantidad, $motivo, $usuario);
        });
    }

    /**
     * Cambia el saldo de un lote (ya bloqueado) y lo anota en el kárdex.
     */
    public function mover(Lote $lote, TipoMovimiento $tipo, int $cantidad, ?string $motivo, ?User $usuario, ?string $dispensacionId = null, ?string $recetaItemId = null): Movimiento
    {
        $lote->cantidad += $cantidad;
        if ($lote->cantidad < 0) {
            throw ValidationException::withMessages(['cantidad' => 'El saldo del lote no puede quedar negativo.']);
        }
        $lote->save();

        return Movimiento::create([
            'centro_id' => $lote->centro_id,
            'medicamento_id' => $lote->medicamento_id,
            'lote_id' => $lote->id,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'saldo_lote' => $lote->cantidad,
            'motivo' => $motivo !== null ? mb_substr($motivo, 0, 200) : null,
            'dispensacion_id' => $dispensacionId,
            'receta_item_id' => $recetaItemId,
            'user_id' => $usuario?->getKey(),
        ]);
    }

    /**
     * Medicamentos con sus existencias en el centro: disponible (sin vencer), vencido (con
     * saldo, por dar de baja) y el próximo vencimiento.
     */
    public function existencias(string $centroId): Builder
    {
        $delCentro = fn ($q) => $q->where('centro_id', $centroId)->where('cantidad', '>', 0);

        return Medicamento::query()
            ->withSum(['lotes as disponible' => fn ($q) => $delCentro($q)->whereDate('vencimiento', '>=', today())], 'cantidad')
            ->withSum(['lotes as vencido' => fn ($q) => $delCentro($q)->whereDate('vencimiento', '<', today())], 'cantidad')
            ->withMin(['lotes as proximo_vencimiento' => fn ($q) => $delCentro($q)->whereDate('vencimiento', '>=', today())], 'vencimiento');
    }

    /**
     * @return array{bajo_minimo: Collection<int, Medicamento>, por_vencer: Collection<int, Lote>, vencidos: Collection<int, Lote>}
     */
    public function alertas(string $centroId): array
    {
        $lotes = fn () => Lote::with('medicamento')->where('centro_id', $centroId)->where('cantidad', '>', 0)->orderBy('vencimiento');

        return [
            'bajo_minimo' => $this->existencias($centroId)->activos()->where('stock_minimo', '>', 0)->orderBy('nombre_generico')->get()
                ->filter(fn (Medicamento $m) => (int) $m->disponible < $m->stock_minimo)->values(),
            'por_vencer' => $lotes()->whereDate('vencimiento', '>=', today())
                ->whereDate('vencimiento', '<=', today()->addDays((int) config('farmacia.dias_alerta_vencimiento')))->get(),
            'vencidos' => $lotes()->whereDate('vencimiento', '<', today())->get(),
        ];
    }
}
