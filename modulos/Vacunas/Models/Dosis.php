<?php

namespace Modulos\Vacunas\Models;

use App\Models\Centro;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Una dosis aplicada (o copiada del carnet físico: «externa»). Se comparte con los demás
 * centros del municipio por el central: solo vacuna, dosis, fecha, lote y centro.
 */
class Dosis extends Model
{
    use Auditable, HasUuids, Sincronizable, SoftDeletes;

    protected $table = 'vac_dosis';

    protected $fillable = ['centro_id', 'paciente_id', 'personal_id', 'vacuna', 'dosis', 'fecha', 'lote', 'externa'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'dosis' => 'integer', 'externa' => 'boolean'];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }
}
