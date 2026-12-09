<?php

namespace App\Models;

use App\Enums\Profesion;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use Database\Factories\PersonalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Profesional de un centro de salud.
 */
class Personal extends Model
{
    /** @use HasFactory<PersonalFactory> */
    use Auditable, HasFactory, HasUuids, Sincronizable, SoftDeletes;

    protected $table = 'personal';

    protected $fillable = [
        'centro_id', 'user_id', 'ci', 'nombres', 'apellidos',
        'profesion', 'matricula_profesional', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'profesion' => Profesion::class,
            'activo' => 'boolean',
        ];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->nombres} {$this->apellidos}"));
    }

    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }
}
