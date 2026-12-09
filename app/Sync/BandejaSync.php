<?php

namespace App\Sync;

use App\Support\Salud;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * sync_outbox: anota que un registro cambió en el centro y hay que enviarlo al central.
 * Se llama desde el trait Sincronizable, dentro de la misma transacción que el cambio.
 * Un registro tiene una sola fila pendiente, aunque cambie muchas veces.
 */
class BandejaSync
{
    public const GUARDAR = 'guardar';

    public const ELIMINAR = 'eliminar';

    public function __construct(private readonly RegistroSync $registro) {}

    public function anotar(Model $modelo, string $operacion): void
    {
        if (! Salud::esLocal()) {
            return;
        }

        $entidad = $this->registro->deModelo($modelo);
        if (! $entidad?->sube) {
            return;
        }

        $ahora = now();
        DB::table('sync_outbox')->upsert(
            [[
                'entidad' => $entidad->nombre(),
                'entidad_id' => $modelo->getKey(),
                'operacion' => $operacion,
                'version' => 1,
                'intentos' => 0,
                'proximo_intento' => null,
                'ultimo_error' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]],
            ['entidad', 'entidad_id'],
            [
                'operacion' => $operacion,
                'version' => DB::raw('version + 1'),
                'intentos' => 0,
                'proximo_intento' => null,
                'ultimo_error' => null,
                'updated_at' => $ahora,
            ],
        );
    }

    public function pendientes(): int
    {
        return DB::table('sync_outbox')->count();
    }
}
