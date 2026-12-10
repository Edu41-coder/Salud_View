<?php

namespace Modulos\Referencias\Models;

use App\Casts\CifradoRed;
use App\Models\Centro;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modulos\Referencias\Enums\Prioridad;

/**
 * Hoja de referencia. Estado: enviada → recibida (el paciente llegó) → respondida
 * (contrarreferencia), o anulada (solo antes de que la reciban).
 */
class Referencia extends Model
{
    use Auditable, HasUuids, Sincronizable;

    public const ENVIADA = 'enviada';

    public const RECIBIDA = 'recibida';

    public const RESPONDIDA = 'respondida';

    public const ANULADA = 'anulada';

    protected $table = 'ref_referencias';

    protected $fillable = [
        'centro_id', 'paciente_id', 'personal_id', 'profesional', 'centro_destino_id', 'destino_externo', 'servicio_destino',
        'prioridad', 'fecha', 'motivo', 'resumen', 'diagnostico_codigo', 'diagnostico', 'tratamiento',
        'presion_sistolica', 'presion_diastolica', 'frecuencia_cardiaca', 'frecuencia_respiratoria', 'temperatura', 'saturacion', 'peso',
        'consentimiento', 'anulada_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'anulada_en' => 'datetime',
            'prioridad' => Prioridad::class,
            'consentimiento' => 'boolean',
            'temperatura' => 'decimal:1',
            'peso' => 'decimal:2',
            'motivo' => CifradoRed::class,
            'resumen' => CifradoRed::class,
            'diagnostico' => CifradoRed::class,
            'tratamiento' => CifradoRed::class,
        ];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function destino(): BelongsTo
    {
        return $this->belongsTo(Centro::class, 'centro_destino_id');
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function contrarreferencia(): HasOne
    {
        return $this->hasOne(Contrarreferencia::class);
    }

    /** Requiere la contrarreferencia cargada. */
    public function estado(): string
    {
        return match (true) {
            $this->anulada_en !== null => self::ANULADA,
            $this->contrarreferencia?->respondida_en !== null => self::RESPONDIDA,
            $this->contrarreferencia !== null => self::RECIBIDA,
            default => self::ENVIADA,
        };
    }

    public function nombreDestino(): string
    {
        return $this->destino?->nombre ?? (string) $this->destino_externo;
    }

    public function esExterna(): bool
    {
        return $this->centro_destino_id === null;
    }
}
