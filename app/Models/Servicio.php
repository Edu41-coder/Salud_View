<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\IdDeterminista;
use App\Models\Concerns\Sincronizable;
use Database\Factories\ServicioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Servicio del catálogo nacional (Medicina General, Pediatría, Odontología...).
 */
class Servicio extends Model
{
    /** @use HasFactory<ServicioFactory> */
    use Auditable, HasFactory, IdDeterminista, Sincronizable, SoftDeletes;

    protected $fillable = ['codigo', 'nombre', 'activo'];

    /**
     * El mismo código da el mismo id en el central y en el centro.
     */
    protected function claveDeterminista(): ?string
    {
        return $this->codigo ? 'servicio:'.strtoupper($this->codigo) : null;
    }

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }
}
