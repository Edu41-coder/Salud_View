<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modulos\HistoriaClinica\Enums\Presentacion;

class ControlPrenatal extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_controles_prenatales';

    protected $fillable = [
        'embarazo_id', 'centro_id', 'personal_id', 'fecha', 'numero', 'edad_gestacional', 'peso',
        'presion_sistolica', 'presion_diastolica', 'altura_uterina', 'fcf', 'presentacion',
        'movimientos_fetales', 'edema', 'hierro', 'observaciones', 'proximo_control',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'proximo_control' => 'date',
            'peso' => 'decimal:2',
            'presentacion' => Presentacion::class,
            'movimientos_fetales' => 'boolean',
            'edema' => 'boolean',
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
