<?php

namespace Modulos\Farmacia\Models;

use App\Models\Centro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lote en existencia. cantidad es el saldo actual; solo lo cambia el Inventario (que deja
 * cada cambio en el kárdex).
 */
class Lote extends Model
{
    use HasUuids;

    protected $table = 'far_lotes';

    protected $fillable = ['centro_id', 'medicamento_id', 'numero', 'vencimiento', 'cantidad'];

    protected function casts(): array
    {
        return ['vencimiento' => 'date', 'cantidad' => 'integer'];
    }

    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(Medicamento::class);
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function vencido(): bool
    {
        return $this->vencimiento->lt(today());
    }

    public function porVencer(): bool
    {
        return ! $this->vencido() && $this->vencimiento->lte(today()->addDays((int) config('farmacia.dias_alerta_vencimiento')));
    }

    /**
     * Lotes que se pueden entregar: con saldo y sin vencer, el que vence primero adelante.
     */
    public function scopeDisponibles(Builder $query): void
    {
        $query->where('cantidad', '>', 0)
            ->whereDate('vencimiento', '>=', today())
            ->orderBy('vencimiento')
            ->orderBy('created_at');
    }
}
