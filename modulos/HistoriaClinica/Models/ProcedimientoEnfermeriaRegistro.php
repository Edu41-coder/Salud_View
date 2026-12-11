<?php

namespace Modulos\HistoriaClinica\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria;

/** Un procedimiento hecho en una atención de enfermería. */
class ProcedimientoEnfermeriaRegistro extends Model
{
    use HasUuids;

    protected $table = 'hcl_enfermeria_procedimientos';

    protected $fillable = ['atencion_id', 'tipo'];

    protected function casts(): array
    {
        return ['tipo' => ProcedimientoEnfermeria::class];
    }
}
