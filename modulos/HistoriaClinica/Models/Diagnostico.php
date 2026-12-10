<?php

namespace Modulos\HistoriaClinica\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modulos\HistoriaClinica\Enums\TipoDiagnostico;

class Diagnostico extends Model
{
    use HasUuids;

    protected $table = 'hcl_diagnosticos';

    protected $fillable = ['consulta_id', 'cie10_codigo', 'tipo', 'principal', 'orden'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoDiagnostico::class,
            'principal' => 'boolean',
        ];
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function cie10(): BelongsTo
    {
        return $this->belongsTo(Cie10::class, 'cie10_codigo', 'codigo');
    }
}
