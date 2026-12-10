<?php

namespace Modulos\HistoriaClinica\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Receta de una consulta. emitida_en se llena al cerrar la consulta.
 */
class Receta extends Model
{
    use HasUuids;

    protected $table = 'hcl_recetas';

    protected $fillable = ['consulta_id', 'emitida_en'];

    protected function casts(): array
    {
        return ['emitida_en' => 'datetime'];
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RecetaItem::class)->orderBy('orden');
    }
}
