<?php

namespace App\Notificaciones\Canales;

use App\Notificaciones\Aviso;
use App\Notificaciones\CanalConfigurable;
use App\Notificaciones\CanalNotificacion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * SMS por una pasarela HTTP (SALUD_NOTIFICACIONES=sms). Dos formatos:
 *
 *  - «android» (por defecto): un celular Android con un chip local y la aplicación libre
 *    «SMS Gateway for Android» (Apache-2.0) en modo local. El servidor del centro le habla
 *    por la red interna, así que **funciona sin internet**; el costo es el del plan del chip.
 *    SALUD_SMS_URL=http://192.168.1.50:8080/message, con su usuario y contraseña.
 *  - «json»: un proveedor o un adaptador propio que reciba POST {"to": "+591…", "text": "…"}
 *    con la clave como token Bearer.
 *
 * Otro proveedor con otra API: una clase nueva que implemente CanalNotificacion.
 * El texto se pasa a letras sin tildes para que el SMS no se parta en más mensajes.
 */
class CanalSms implements CanalConfigurable, CanalNotificacion
{
    public function nombre(): string
    {
        return 'sms';
    }

    public function faltaConfigurar(): ?string
    {
        $config = config('salud.avisos.sms');

        return match (true) {
            blank($config['url'] ?? null) => 'SALUD_SMS_URL',
            ! in_array($config['formato'] ?? '', ['android', 'json'], true) => 'SALUD_SMS_FORMATO (android o json)',
            $config['formato'] === 'android' && blank($config['usuario'] ?? null) => 'SALUD_SMS_USUARIO',
            blank($config['clave'] ?? null) => 'SALUD_SMS_CLAVE',
            default => null,
        };
    }

    public function enviar(Aviso $aviso): void
    {
        if ($falta = $this->faltaConfigurar()) {
            throw new RuntimeException("Falta configurar {$falta}.");
        }

        $config = config('salud.avisos.sms');
        $texto = Str::ascii($aviso->texto);
        $http = Http::timeout(15)->acceptJson();

        $respuesta = $config['formato'] === 'android'
            ? $http->withBasicAuth((string) $config['usuario'], (string) $config['clave'])
                ->post($config['url'], ['message' => $texto, 'phoneNumbers' => [$aviso->celular]])
            : $http->withToken((string) $config['clave'])
                ->post($config['url'], ['to' => $aviso->celular, 'text' => $texto]);

        $respuesta->throw();
    }
}
