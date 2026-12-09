<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Servicio habilitado en un centro, con la letra de sus turnos (A → A-015).
 */
class CentroServicio extends Pivot
{
    use Auditable, HasUuids, Sincronizable;

    protected $table = 'centro_servicio';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['centro_id', 'servicio_id', 'prefijo_turno', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }
}
