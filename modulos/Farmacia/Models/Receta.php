<?php

namespace Modulos\Farmacia\Models;

use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modulos\Farmacia\Enums\EstadoReceta;
use Modulos\Farmacia\Enums\OrigenReceta;

/**
 * Receta por entregar en la farmacia del centro.
 */
class Receta extends Model
{
    use Auditable, HasUuids;

    protected $table = 'far_recetas';

    protected $fillable = ['centro_id', 'paciente_id', 'origen', 'receta_origen_id', 'prescriptor_id', 'prescriptor_nombre', 'emitida_en', 'estado', 'cerrada_en'];

    protected function casts(): array
    {
        return [
            'origen' => OrigenReceta::class,
            'estado' => EstadoReceta::class,
            'emitida_en' => 'datetime',
            'cerrada_en' => 'datetime',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function prescriptor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'prescriptor_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RecetaItem::class)->orderBy('orden');
    }

    public function dispensaciones(): HasMany
    {
        return $this->hasMany(Dispensacion::class)->orderBy('created_at');
    }

    /**
     * Quién recetó: el profesional del centro o el nombre escrito en la receta en papel.
     */
    protected function quienReceto(): Attribute
    {
        return Attribute::get(fn () => $this->prescriptor?->nombre_completo ?? $this->prescriptor_nombre ?? '—');
    }

    public function scopeAbiertas(Builder $query): void
    {
        $query->whereIn('estado', [EstadoReceta::Pendiente, EstadoReceta::Parcial]);
    }
}
