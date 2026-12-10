<?php

namespace Modulos\Farmacia\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una entrega al paciente (una receta puede tener varias si se entregó por partes).
 */
class Dispensacion extends Model
{
    use HasUuids;

    protected $table = 'far_dispensaciones';

    public const UPDATED_AT = null;

    protected $fillable = ['receta_id', 'user_id'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }
}
