<?php

namespace App\Notificaciones;

/**
 * Un canal que necesita datos en .env. salud:verificar y la pantalla de avisos muestran
 * lo que falta.
 */
interface CanalConfigurable
{
    /** Qué falta configurar, o null si está listo. Sin valores secretos. */
    public function faltaConfigurar(): ?string;
}
