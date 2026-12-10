<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un aviso al paciente en la cola (Etapa 14). El celular y el texto van cifrados y se
 * borran cuando el aviso sale o se da por perdido: después queda solo qué tipo de aviso
 * fue, cuándo y por qué canal. Ver App\Notificaciones\Notificador.
 *
 * @property string $estado
 */
class Notificacion extends Model
{
    use HasUuids;

    public const PENDIENTE = 'pendiente';

    public const ENVIADA = 'enviada';

    public const FALLIDA = 'fallida';

    public const VENCIDA = 'vencida';

    public const CANCELADA = 'cancelada';

    public const ESTADOS = [
        self::PENDIENTE => 'Por enviar',
        self::ENVIADA => 'Enviada',
        self::FALLIDA => 'No se pudo enviar',
        self::VENCIDA => 'Vencida',
        self::CANCELADA => 'Cancelada',
    ];

    protected $table = 'notificaciones';

    protected $fillable = [
        'centro_id', 'tipo', 'clave', 'celular', 'texto', 'estado', 'canal',
        'intentos', 'enviar_desde', 'vence_en', 'enviada_en', 'error',
    ];

    protected $hidden = ['celular', 'texto'];

    protected function casts(): array
    {
        return [
            'celular' => 'encrypted',
            'texto' => 'encrypted',
            'enviar_desde' => 'datetime',
            'vence_en' => 'datetime',
            'enviada_en' => 'datetime',
            'intentos' => 'integer',
        ];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /** Cierra el aviso y borra el celular y el texto. */
    public function cerrar(string $estado, array $datos = []): void
    {
        $this->update([...$datos, 'estado' => $estado, 'celular' => null, 'texto' => null]);
    }
}
