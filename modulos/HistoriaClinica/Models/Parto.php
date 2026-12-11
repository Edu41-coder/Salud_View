<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modulos\HistoriaClinica\Enums\AtendidoPor;
use Modulos\HistoriaClinica\Enums\LugarParto;
use Modulos\HistoriaClinica\Enums\TipoParto;

/** Parto de un embarazo (Etapa 15), con sus recién nacidos. Uno por embarazo. */
class Parto extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_partos';

    protected $fillable = [
        'embarazo_id', 'centro_id', 'personal_id', 'fecha_hora', 'edad_gestacional', 'tipo', 'lugar',
        'atendido_por', 'complicado', 'complicaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'tipo' => TipoParto::class,
            'lugar' => LugarParto::class,
            'atendido_por' => AtendidoPor::class,
            'complicado' => 'boolean',
            'complicaciones' => 'encrypted',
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

    public function recienNacidos(): HasMany
    {
        return $this->hasMany(RecienNacido::class)->orderBy('orden');
    }
}
