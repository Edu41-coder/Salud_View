<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modulos\HistoriaClinica\Enums\MetodoAnticonceptivo;

/** Control de la madre en los 42 días después del parto (Etapa 15). */
class ControlPuerperio extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_controles_puerperio';

    protected $fillable = [
        'embarazo_id', 'centro_id', 'personal_id', 'fecha', 'numero', 'dias_posparto',
        'presion_sistolica', 'presion_diastolica', 'temperatura', 'involucion_normal', 'loquios_normales',
        'lactancia_exclusiva', 'anticoncepcion', 'hierro', 'observaciones', 'proximo_control',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'proximo_control' => 'date',
            'temperatura' => 'decimal:1',
            'involucion_normal' => 'boolean',
            'loquios_normales' => 'boolean',
            'lactancia_exclusiva' => 'boolean',
            'anticoncepcion' => MetodoAnticonceptivo::class,
            'hierro' => 'boolean',
            'observaciones' => 'encrypted',
        ];
    }

    public function embarazo(): BelongsTo
    {
        return $this->belongsTo(Embarazo::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }
}
