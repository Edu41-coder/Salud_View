<?php

namespace Modulos\Citas\Models;

use App\Enums\Departamento;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Feriado nacional (departamento nulo) o departamental.
 */
class Feriado extends Model
{
    use Auditable, HasUuids, Sincronizable;

    protected $table = 'cit_feriados';

    protected $fillable = ['fecha', 'descripcion', 'departamento'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'departamento' => Departamento::class,
        ];
    }

    /**
     * Feriados que se aplican a un departamento: los nacionales y los de ese departamento.
     */
    public function scopeParaDepartamento(Builder $query, Departamento $departamento): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('departamento')->orWhere('departamento', $departamento->value));
    }
}
