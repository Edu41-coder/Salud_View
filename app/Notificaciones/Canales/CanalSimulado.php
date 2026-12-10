<?php

namespace App\Notificaciones\Canales;

use App\Notificaciones\Aviso;
use App\Notificaciones\CanalNotificacion;

/**
 * No envía nada: da el aviso por enviado (SALUD_NOTIFICACIONES=simulado). Sirve para la
 * capacitación y para probar la cola sin gastar mensajes. salud:verificar avisa si queda
 * activo en producción.
 */
class CanalSimulado implements CanalNotificacion
{
    public function nombre(): string
    {
        return 'simulado';
    }

    public function enviar(Aviso $aviso): void {}
}
