<?php

namespace Modulos\Citas\Models;

use App\Models\Centro;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\Prioridad;

/**
 * Un cupo asignado a un paciente.
 */
class Cita extends Model
{
    use Auditable, HasUuids, Sincronizable;

    protected $table = 'cit_citas';

    protected $fillable = [
        'cupo_id', 'paciente_id', 'centro_id', 'canal_origen', 'estado',
        'prioridad', 'codigo_corto', 'creada_por', 'cancelada_en',
    ];

    protected function casts(): array
    {
        return [
            'canal_origen' => CanalOrigen::class,
            'estado' => EstadoCita::class,
            'prioridad' => Prioridad::class,
            'cancelada_en' => 'datetime',
        ];
    }

    public function cupo(): BelongsTo
    {
        return $this->belongsTo(Cupo::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function creadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creada_por');
    }

    public function turno(): HasOne
    {
        return $this->hasOne(Turno::class);
    }
}
