<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use Database\Factories\ServicioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Servicio del catálogo nacional (Medicina General, Pediatría, Odontología...).
 */
class Servicio extends Model
{
    /** @use HasFactory<ServicioFactory> */
    use Auditable, HasFactory, HasUuids, Sincronizable, SoftDeletes;

    protected $fillable = ['codigo', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }
}
