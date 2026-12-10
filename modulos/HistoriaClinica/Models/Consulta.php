<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Centro;
use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;

/**
 * Una atención registrada en la historia clínica. Mientras está en borrador solo la ve y la
 * edita su autor; cerrada ya no cambia (Norma Técnica del Expediente Clínico): las
 * correcciones se agregan como aclaraciones.
 */
class Consulta extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected $table = 'hcl_consultas';

    /** Campos clínicos que el profesional escribe. */
    public const TEXTOS = ['motivo', 'enfermedad_actual', 'examen_fisico', 'plan'];

    public const SIGNOS = [
        'presion_sistolica', 'presion_diastolica', 'frecuencia_cardiaca', 'frecuencia_respiratoria',
        'temperatura', 'saturacion', 'peso', 'talla',
    ];

    /** Lo único que se puede completar en una consulta cerrada: el vínculo con su cita. */
    private const EDITABLES_CERRADA = ['cita_id', 'servicio_id', 'updated_at'];

    protected $fillable = [
        'centro_id', 'paciente_id', 'personal_id', 'servicio_id', 'cita_id',
        'atendida_en', 'primera_vez', 'estado', 'cerrada_en',
        ...self::TEXTOS, ...self::SIGNOS,
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoConsulta::class,
            'atendida_en' => 'datetime',
            'cerrada_en' => 'datetime',
            'primera_vez' => 'boolean',
            'motivo' => 'encrypted',
            'enfermedad_actual' => 'encrypted',
            'examen_fisico' => 'encrypted',
            'plan' => 'encrypted',
            'temperatura' => 'decimal:1',
            'peso' => 'decimal:2',
            'talla' => 'decimal:1',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Consulta $consulta) {
            if ($consulta->getOriginal('estado') === EstadoConsulta::Cerrada
                && array_diff(array_keys($consulta->getDirty()), self::EDITABLES_CERRADA) !== []) {
                throw new LogicException('Una consulta cerrada no se modifica: agrega una aclaración.');
            }
        });

        static::deleting(function (Consulta $consulta) {
            if ($consulta->getOriginal('estado') === EstadoConsulta::Cerrada) {
                throw new LogicException('Una consulta cerrada no se elimina.');
            }
        });
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function diagnosticos(): HasMany
    {
        return $this->hasMany(Diagnostico::class)->orderBy('orden');
    }

    public function receta(): HasOne
    {
        return $this->hasOne(Receta::class);
    }

    public function aclaraciones(): HasMany
    {
        return $this->hasMany(Aclaracion::class)->orderBy('created_at');
    }

    public function estaCerrada(): bool
    {
        return $this->estado === EstadoConsulta::Cerrada;
    }

    /**
     * Índice de masa corporal (kg/m²), si hay peso y talla.
     */
    protected function imc(): Attribute
    {
        return Attribute::get(fn () => $this->peso > 0 && $this->talla > 0
            ? round((float) $this->peso / (((float) $this->talla / 100) ** 2), 1)
            : null);
    }

    /**
     * ¿Tiene algo escrito? Un borrador vacío se puede descartar sin perder nada.
     */
    public function tieneContenido(): bool
    {
        foreach ([...self::TEXTOS, ...self::SIGNOS] as $campo) {
            if (filled($this->{$campo})) {
                return true;
            }
        }

        return false;
    }
}
