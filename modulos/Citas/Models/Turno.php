<?php

namespace Modulos\Citas\Models;

use App\Models\Concerns\Sincronizable;
use App\Models\Consultorio;
use App\Models\Personal;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modulos\Citas\Enums\EstadoTurno;

/**
 * El número en la cola del día (A-015). No lleva datos personales: es lo que se
 * muestra en la pantalla del pasillo y en el ticket.
 */
class Turno extends Model
{
    use HasUuids, Sincronizable;

    protected $table = 'cit_turnos';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'secuencia' => 'integer',
            'nivel_prioridad' => 'integer',
            'estado' => EstadoTurno::class,
            'veces_llamado' => 'integer',
            'primer_llamado_en' => 'datetime',
            'llamado_en' => 'datetime',
            'atendido_en' => 'datetime',
        ];
    }

    public static function formatearNumero(string $prefijo, int $secuencia): string
    {
        return $prefijo.'-'.str_pad((string) $secuencia, 3, '0', STR_PAD_LEFT);
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class);
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function consultorio(): BelongsTo
    {
        return $this->belongsTo(Consultorio::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }

    /**
     * Texto que anuncia la pantalla: "Turno A 15, Consultorio 3".
     */
    protected function anuncio(): Attribute
    {
        return Attribute::get(fn () => "Turno {$this->prefijo} {$this->secuencia}, {$this->consultorio->nombre}");
    }

    /**
     * Orden de atención: emergencias, luego prioridades, luego por orden de llegada.
     */
    public function scopeEnOrdenDeAtencion(Builder $query): void
    {
        $query->orderByDesc('nivel_prioridad')->orderBy('secuencia');
    }

    public function scopeDelDia(Builder $query, string $centroId, ?string $fecha = null): void
    {
        $query->where('centro_id', $centroId)->whereDate('fecha', $fecha ?? today()->toDateString());
    }
}
