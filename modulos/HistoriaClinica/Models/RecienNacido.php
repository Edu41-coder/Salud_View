<?php

namespace Modulos\HistoriaClinica\Models;

use App\Enums\Sexo;
use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Recién nacido de un parto (Etapa 15). Si nació vivo queda registrado como paciente. */
class RecienNacido extends Model
{
    use Auditable, HasUuids;

    /** Menos de 2500 g: bajo peso al nacer. */
    public const BAJO_PESO_GRAMOS = 2500;

    protected $table = 'hcl_recien_nacidos';

    protected $fillable = [
        'parto_id', 'paciente_id', 'orden', 'sexo', 'vivo', 'peso_gramos', 'talla', 'perimetro_cefalico',
        'apgar_1', 'apgar_5', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'sexo' => Sexo::class,
            'vivo' => 'boolean',
            'talla' => 'decimal:1',
            'perimetro_cefalico' => 'decimal:1',
            'observaciones' => 'encrypted',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function bajoPeso(): bool
    {
        return $this->peso_gramos !== null && $this->peso_gramos < self::BAJO_PESO_GRAMOS;
    }
}
