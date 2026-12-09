<?php

namespace App\Models;

use App\Enums\Departamento;
use App\Enums\TipoCentro;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use App\Support\Salud;
use Database\Factories\CentroFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Establecimiento de salud.
 */
class Centro extends Model
{
    /** @use HasFactory<CentroFactory> */
    use Auditable, HasFactory, HasUuids, Sincronizable, SoftDeletes;

    protected $fillable = [
        'codigo', 'nombre', 'tipo', 'departamento', 'municipio',
        'direccion', 'telefono', 'latitud', 'longitud', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCentro::class,
            'departamento' => Departamento::class,
            'nivel' => 'integer',
            'latitud' => 'decimal:7',
            'longitud' => 'decimal:7',
            'activo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // El nivel de atención se deduce siempre del tipo de establecimiento.
        static::saving(function (Centro $centro) {
            $centro->nivel = $centro->tipo->nivel();
        });
    }

    /**
     * Centro de esta instalación en modo local (según SALUD_CENTRO), o null en el central.
     */
    public static function actual(): ?self
    {
        $codigo = Salud::centro();

        return $codigo ? static::where('codigo', $codigo)->first() : null;
    }

    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'centro_servicio')
            ->using(CentroServicio::class)
            ->withPivot(['id', 'prefijo_turno', 'activo'])
            ->withTimestamps();
    }

    public function centroServicios(): HasMany
    {
        return $this->hasMany(CentroServicio::class);
    }

    public function consultorios(): HasMany
    {
        return $this->hasMany(Consultorio::class);
    }

    public function personal(): HasMany
    {
        return $this->hasMany(Personal::class);
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }
}
