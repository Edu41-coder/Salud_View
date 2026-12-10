<?php

namespace Modulos\Referencias\Models;

use App\Casts\CifradoRed;
use App\Models\Centro;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Llegada del paciente al destino y la respuesta (contrarreferencia) al centro de origen.
 */
class Contrarreferencia extends Model
{
    use Auditable, HasUuids, Sincronizable;

    protected $table = 'ref_contrarreferencias';

    protected $fillable = [
        'referencia_id', 'centro_id', 'personal_id', 'profesional', 'recibida_en', 'respondida_en',
        'diagnostico_codigo', 'diagnostico', 'resumen', 'indicaciones',
    ];

    protected function casts(): array
    {
        return [
            'recibida_en' => 'datetime',
            'respondida_en' => 'datetime',
            'diagnostico' => CifradoRed::class,
            'resumen' => CifradoRed::class,
            'indicaciones' => CifradoRed::class,
        ];
    }

    public function referencia(): BelongsTo
    {
        return $this->belongsTo(Referencia::class);
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }
}
