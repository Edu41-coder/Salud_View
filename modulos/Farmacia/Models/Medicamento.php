<?php

namespace Modulos\Farmacia\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Medicamento del catálogo (según la LINAME). No se borra: se desactiva.
 */
class Medicamento extends Model
{
    use Auditable, HasUuids;

    protected $table = 'far_medicamentos';

    protected $fillable = ['codigo_liname', 'nombre_generico', 'concentracion', 'forma_farmaceutica', 'unidad', 'stock_minimo', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'stock_minimo' => 'integer'];
    }

    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class);
    }

    /**
     * «Paracetamol 500 mg comprimido».
     */
    protected function nombre(): Attribute
    {
        return Attribute::get(fn () => trim(preg_replace('/\s+/', ' ', "{$this->nombre_generico} {$this->concentracion} {$this->forma_farmaceutica}")));
    }

    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }

    public function scopeBuscar(Builder $query, ?string $texto): void
    {
        foreach (preg_split('/\s+/', trim((string) $texto), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $palabra = '%'.addcslashes($palabra, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('nombre_generico', 'like', $palabra)
                ->orWhere('concentracion', 'like', $palabra)
                ->orWhere('forma_farmaceutica', 'like', $palabra)
                ->orWhere('codigo_liname', 'like', $palabra));
        }
    }
}
