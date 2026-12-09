<?php

namespace App\Notificaciones;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envía los avisos por los canales activos (config salud.notificaciones). Un canal que
 * falla no detiene a los demás ni a la operación que dio origen al aviso.
 */
class Notificador
{
    /** @var array<string, CanalNotificacion> */
    private array $canales = [];

    public function registrar(CanalNotificacion $canal): void
    {
        $this->canales[$canal->nombre()] = $canal;
    }

    /**
     * @return list<string> Canales registrados y activos.
     */
    public function activos(): array
    {
        return array_values(array_filter(
            (array) config('salud.notificaciones'),
            fn (string $nombre) => isset($this->canales[$nombre]),
        ));
    }

    /**
     * @return list<string> Canales por los que salió el aviso.
     */
    public function enviar(?string $celular, string $texto): array
    {
        if (blank($celular)) {
            return [];
        }

        $enviados = [];

        foreach ($this->activos() as $nombre) {
            try {
                $this->canales[$nombre]->enviar(new Aviso($celular, $texto));
                $enviados[] = $nombre;
            } catch (Throwable $e) {
                // Solo el canal y el tipo de error: el mensaje podría contener el teléfono.
                Log::warning('Aviso no enviado', ['canal' => $nombre, 'error' => $e::class]);
            }
        }

        return $enviados;
    }
}
