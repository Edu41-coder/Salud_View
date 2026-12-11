<?php

namespace Modulos\HistoriaClinica\Models;

use Illuminate\Database\Eloquent\Model;

/** Una dosis del esquema de suplementos del menor de 5 años (se importa con salud:suplementos). */
class EsquemaSuplemento extends Model
{
    protected $table = 'hcl_suplementos_esquema';

    protected $fillable = ['suplemento', 'nombre', 'dosis', 'etiqueta', 'cantidad', 'edad_dias', 'edad_maxima_dias', 'orden'];

    protected function casts(): array
    {
        return ['dosis' => 'integer', 'edad_dias' => 'integer', 'edad_maxima_dias' => 'integer', 'orden' => 'integer'];
    }
}
