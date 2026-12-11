<?php

namespace Modulos\HistoriaClinica\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Medicamento aplicado en una atención de enfermería (dosis y vía, cifradas). */
class MedicamentoEnfermeria extends Model
{
    use HasUuids;

    protected $table = 'hcl_enfermeria_medicamentos';

    protected $fillable = ['atencion_id', 'orden', 'medicamento', 'cantidad', 'indicaciones'];

    protected function casts(): array
    {
        return ['indicaciones' => 'encrypted'];
    }
}
