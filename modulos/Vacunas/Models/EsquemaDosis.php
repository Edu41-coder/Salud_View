<?php

namespace Modulos\Vacunas\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Una dosis del esquema de vacunación (catálogo de referencia del PAI, igual en todas las
 * instalaciones): se carga con salud:pai. Sin edad = vacuna a demanda (sin fecha prevista).
 */
class EsquemaDosis extends Model
{
    protected $table = 'vac_esquema';

    protected $fillable = ['vacuna', 'vacuna_nombre', 'protege', 'dosis', 'etiqueta', 'edad_dias', 'edad_maxima_dias', 'sexo', 'orden'];

    protected function casts(): array
    {
        return ['dosis' => 'integer', 'edad_dias' => 'integer', 'edad_maxima_dias' => 'integer', 'orden' => 'integer'];
    }

    public function aDemanda(): bool
    {
        return $this->edad_dias === null;
    }
}
