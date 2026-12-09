<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use Database\Factories\ConsultorioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consultorio extends Model
{
    /** @use HasFactory<ConsultorioFactory> */
    use Auditable, HasFactory, HasUuids, Sincronizable, SoftDeletes;

    protected $fillable = ['centro_id', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }
}
