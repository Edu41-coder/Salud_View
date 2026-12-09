<?php

namespace Modulos\Citas\Models;

use App\Models\Centro;
use App\Models\Concerns\Sincronizable;
use App\Models\Consultorio;
use App\Models\Personal;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\EstadoCupo;
use Ramsey\Uuid\Uuid;

/**
 * Espacio de atención reservable. Lo genera Services\GeneradorCupos a partir de un horario.
 * No se audita: lo crea el sistema, no una persona.
 */
class Cupo extends Model
{
    use HasUuids, Sincronizable;

    protected $table = 'cit_cupos';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'canal' => CanalCupo::class,
            'estado' => EstadoCupo::class,
            'liberado_en' => 'datetime',
        ];
    }

    /**
     * Id determinista: el mismo horario, fecha y hora dan siempre el mismo UUID (v5),
     * en el central y en cualquier centro, sin necesidad de conexión.
     */
    public static function idPara(string $horarioId, string $fecha, string $hora): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, "salud-view:cupo:{$horarioId}:{$fecha}:".substr($hora, 0, 5))->toString();
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function horario(): BelongsTo
    {
        return $this->belongsTo(Horario::class);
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
}
