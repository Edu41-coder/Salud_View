<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Entrega de una dosis de suplemento a un menor de 5 años (Etapa 15). */
class EntregaSuplemento extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_suplementos';

    protected $fillable = ['centro_id', 'paciente_id', 'personal_id', 'fecha', 'suplemento', 'dosis', 'edad_dias'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'dosis' => 'integer', 'edad_dias' => 'integer'];
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }
}
