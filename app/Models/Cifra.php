<?php

namespace App\Models;

use App\Models\Concerns\IdDeterminista;
use App\Models\Concerns\Sincronizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cifras de un reporte de un centro en un periodo (Etapa 11). Las calcula el centro
 * (GeneradorCifras) y suben al central, que las suma por municipio (Consolidador).
 * Solo conteos: nunca datos de una persona.
 *
 * @property array<string, mixed> $datos
 */
class Cifra extends Model
{
    use IdDeterminista, Sincronizable;

    protected $table = 'cifras';

    protected $fillable = ['centro_id', 'reporte', 'periodo', 'datos', 'generado_en'];

    protected function casts(): array
    {
        return [
            'datos' => 'array',
            'generado_en' => 'datetime',
        ];
    }

    /** Mismo id en el centro y en el central, y regenerar nunca duplica. */
    protected function claveDeterminista(): ?string
    {
        return "cifra:{$this->centro_id}:{$this->reporte}:{$this->periodo}";
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }
}
