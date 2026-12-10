<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Signos vitales que toma enfermería antes de la consulta (Etapa 12).
 */
class Preconsulta extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_preconsultas';

    protected $fillable = ['centro_id', 'paciente_id', 'personal_id', 'tomada_en', ...Consulta::SIGNOS, 'nota', 'consulta_id'];

    protected function casts(): array
    {
        return [
            'tomada_en' => 'datetime',
            'nota' => 'encrypted',
            'temperatura' => 'decimal:1',
            'peso' => 'decimal:2',
            'talla' => 'decimal:1',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    /** Índice de masa corporal (kg/m²), como en la consulta. */
    protected function imc(): Attribute
    {
        return Attribute::get(fn () => $this->peso > 0 && $this->talla > 0
            ? round((float) $this->peso / (((float) $this->talla / 100) ** 2), 1)
            : null);
    }
}
