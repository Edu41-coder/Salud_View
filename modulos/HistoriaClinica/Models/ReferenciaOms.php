<?php

namespace Modulos\HistoriaClinica\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Una fila de las tablas LMS de los patrones de crecimiento de la OMS.
 */
class ReferenciaOms extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'hcl_oms_referencia';

    protected $primaryKey = null;

    protected $fillable = ['indicador', 'sexo', 'x', 'l', 'm', 's'];

    protected function casts(): array
    {
        return ['x' => 'float', 'l' => 'float', 'm' => 'float', 's' => 'float'];
    }
}
