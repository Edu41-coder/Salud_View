<?php

namespace Modulos\Citas\Models;

use App\Models\Centro;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use App\Models\Consultorio;
use App\Models\Personal;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modulos\Citas\database\factories\HorarioFactory;

/**
 * Plantilla semanal de atención de un profesional en un servicio y consultorio.
 */
class Horario extends Model
{
    /** @use HasFactory<HorarioFactory> */
    use Auditable, HasFactory, HasUuids, Sincronizable, SoftDeletes;

    public const DIAS = [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves',
        5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];

    protected $table = 'cit_horarios';

    protected $fillable = [
        'centro_id', 'personal_id', 'servicio_id', 'consultorio_id',
        'dia_semana', 'hora_inicio', 'hora_fin', 'duracion_min',
        'cupos_online', 'cupos_presencial', 'cupos_prioridad',
        'vigente_desde', 'vigente_hasta',
    ];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
            'duracion_min' => 'integer',
            'cupos_online' => 'integer',
            'cupos_presencial' => 'integer',
            'cupos_prioridad' => 'integer',
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
        ];
    }

    protected static function newFactory(): HorarioFactory
    {
        return HorarioFactory::new();
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function consultorio(): BelongsTo
    {
        return $this->belongsTo(Consultorio::class);
    }

    protected function nombreDia(): Attribute
    {
        return Attribute::get(fn () => self::DIAS[$this->dia_semana] ?? '');
    }

    protected function totalCupos(): Attribute
    {
        return Attribute::get(fn () => $this->cupos_online + $this->cupos_presencial + $this->cupos_prioridad);
    }

    /**
     * Horarios vigentes en algún momento entre $desde y $hasta (null = sin fin).
     */
    public function scopeVigentesEntre(Builder $query, string $desde, ?string $hasta): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $desde));

        if ($hasta !== null) {
            $query->where('vigente_desde', '<=', $hasta);
        }
    }
}
