<?php

namespace Modulos\HistoriaClinica\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RecetaItem extends Model
{
    use HasUuids;

    protected $table = 'hcl_receta_items';

    protected $fillable = ['receta_id', 'orden', 'medicamento', 'codigo_liname', 'cantidad', 'indicaciones'];

    protected function casts(): array
    {
        return ['indicaciones' => 'encrypted'];
    }
}
