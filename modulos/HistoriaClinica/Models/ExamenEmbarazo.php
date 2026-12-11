<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modulos\HistoriaClinica\Enums\ExamenPrenatal;

/** Examen de la embarazada (Etapa 15): el resultado va cifrado; «alterado» cuenta en el reporte. */
class ExamenEmbarazo extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_examenes_prenatales';

    protected $fillable = ['embarazo_id', 'centro_id', 'personal_id', 'fecha', 'tipo', 'resultado', 'alterado'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'tipo' => ExamenPrenatal::class, 'resultado' => 'encrypted', 'alterado' => 'boolean'];
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }
}
