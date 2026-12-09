<?php

namespace App\Notificaciones;

/**
 * Un medio para avisar al paciente (SMS, WhatsApp, correo…). Cada canal es una clase
 * intercambiable que se registra en el Notificador y se activa por centro con
 * SALUD_NOTIFICACIONES. Ninguno es obligatorio: sin canales, el paciente ve su ficha en
 * pantalla y el sistema funciona igual.
 *
 * Reglas para quien implemente un canal: no escribir el teléfono ni el texto en los logs,
 * y lanzar una excepción si el envío falla (el Notificador la registra sin datos).
 */
interface CanalNotificacion
{
    /** Nombre corto con el que se activa en SALUD_NOTIFICACIONES (p. ej. «sms»). */
    public function nombre(): string;

    public function enviar(Aviso $aviso): void;
}
