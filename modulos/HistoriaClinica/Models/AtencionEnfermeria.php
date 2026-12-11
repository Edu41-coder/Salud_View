<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria;

/**
 * Atención de enfermería (Etapa 18): curación, inyectable, nebulización… sin médico.
 * Su autor la corrige el mismo día; desde el día siguiente queda cerrada y solo admite
 * aclaraciones, como la consulta médica.
 */
class AtencionEnfermeria extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_atenciones_enfermeria';

    protected $fillable = [
        'centro_id', 'paciente_id', 'personal_id', 'atendida_en', 'primera_vez',
        'motivo', 'observaciones', 'receta_emitida_en', ...Consulta::SIGNOS,
    ];

    protected function casts(): array
    {
        return [
            'atendida_en' => 'datetime',
            'receta_emitida_en' => 'datetime',
            'primera_vez' => 'boolean',
            'motivo' => 'encrypted',
            'observaciones' => 'encrypted',
            'temperatura' => 'decimal:1',
            'peso' => 'decimal:2',
            'talla' => 'decimal:1',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }

    public function procedimientos(): HasMany
    {
        return $this->hasMany(ProcedimientoEnfermeriaRegistro::class, 'atencion_id');
    }

    public function medicamentos(): HasMany
    {
        return $this->hasMany(MedicamentoEnfermeria::class, 'atencion_id')->orderBy('orden');
    }

    public function aclaraciones(): HasMany
    {
        return $this->hasMany(AclaracionEnfermeria::class, 'atencion_id')->orderBy('created_at');
    }

    /** Abierta = de hoy: su autor todavía puede corregirla. */
    public function estaCerrada(): bool
    {
        return ! $this->atendida_en->isToday();
    }

    public function esDe(?Personal $personal): bool
    {
        return $personal !== null && $personal->id === $this->personal_id;
    }

    /** @return list<ProcedimientoEnfermeria> */
    public function tipos(): array
    {
        return $this->procedimientos->pluck('tipo')->all();
    }

    protected function imc(): Attribute
    {
        return Attribute::get(fn () => $this->peso > 0 && $this->talla > 0
            ? round((float) $this->peso / (((float) $this->talla / 100) ** 2), 1)
            : null);
    }
}
