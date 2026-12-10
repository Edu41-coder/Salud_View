<?php

namespace Modulos\Odontologia\Models;

use Illuminate\Database\Eloquent\Model;
use Modulos\Odontologia\Enums\Procedimiento;

class ProcedimientoDental extends Model
{
    public $timestamps = false;

    protected $table = 'odo_procedimientos';

    protected $fillable = ['atencion_id', 'pieza', 'tipo'];

    protected function casts(): array
    {
        return ['pieza' => 'integer', 'tipo' => Procedimiento::class];
    }
}
