<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alergias y antecedentes personales y familiares del paciente.
 */
class Antecedentes extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_antecedentes';

    protected $fillable = ['paciente_id', 'alergias', 'personales', 'familiares'];

    protected function casts(): array
    {
        return [
            'alergias' => 'encrypted',
            'personales' => 'encrypted',
            'familiares' => 'encrypted',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }
}
