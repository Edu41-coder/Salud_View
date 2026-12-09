<?php

namespace Modulos\Citas\Models;

use App\Models\Concerns\Sincronizable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Una respuesta anónima a «¿Cómo fue tu atención hoy?». Sin datos de la persona.
 */
class Encuesta extends Model
{
    use HasUuids, Sincronizable;

    /** Puntaje => texto que ve el paciente. */
    public const RESPUESTAS = [4 => 'Muy bien', 3 => 'Bien', 2 => 'Regular', 1 => 'Mal'];

    protected $table = 'cit_encuestas';

    protected $fillable = ['centro_id', 'fecha', 'puntaje'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'puntaje' => 'integer'];
    }
}
