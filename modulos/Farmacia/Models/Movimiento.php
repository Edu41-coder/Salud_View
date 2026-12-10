<?php

namespace Modulos\Farmacia\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Modulos\Farmacia\Enums\TipoMovimiento;

/**
 * Línea del kárdex: solo inserción.
 */
class Movimiento extends Model
{
    use HasUuids;

    protected $table = 'far_movimientos';

    public const UPDATED_AT = null;

    protected $fillable = ['centro_id', 'medicamento_id', 'lote_id', 'tipo', 'cantidad', 'saldo_lote', 'motivo', 'dispensacion_id', 'receta_item_id', 'user_id'];

    protected function casts(): array
    {
        return ['tipo' => TipoMovimiento::class, 'cantidad' => 'integer', 'saldo_lote' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El kárdex no se modifica: registra un ajuste.'));
        static::deleting(fn () => throw new LogicException('El kárdex no se borra.'));
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
