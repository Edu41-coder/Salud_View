<?php

namespace Modulos\Odontologia\Models;

use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una atención odontológica con su odontograma. Se corrige solo el mismo día y por su
 * autor; después queda como está.
 */
class Atencion extends Model
{
    use Auditable, HasUuids;

    protected $table = 'odo_atenciones';

    protected $fillable = [
        'centro_id', 'paciente_id', 'personal_id', 'fecha', 'primera_vez', 'motivo', 'observaciones',
        'cariados', 'perdidos', 'obturados', 'cariados_temporales', 'extraccion_temporales', 'obturados_temporales',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'primera_vez' => 'boolean', 'motivo' => 'encrypted', 'observaciones' => 'encrypted'];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }

    public function hallazgos(): HasMany
    {
        return $this->hasMany(HallazgoDental::class);
    }

    public function procedimientos(): HasMany
    {
        return $this->hasMany(ProcedimientoDental::class);
    }

    public function cpod(): int
    {
        return $this->cariados + $this->perdidos + $this->obturados;
    }

    public function ceod(): int
    {
        return $this->cariados_temporales + $this->extraccion_temporales + $this->obturados_temporales;
    }

    public function editablePor(?Personal $personal): bool
    {
        return $personal !== null && $personal->id === $this->personal_id && $this->fecha->isToday();
    }
}
