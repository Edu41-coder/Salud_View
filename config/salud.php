<?php

use Modulos\Citas\CitasServiceProvider;

/*
|--------------------------------------------------------------------------
| Configuración de Salud View
|--------------------------------------------------------------------------
|
| Un mismo código se instala en dos modos:
|   - central: servidor en la nube (reservas en línea, consolidación).
|   - local:   servidor dentro del centro de salud (ventanilla, cola, QR).
|
| Lee siempre estos valores con la clase App\Support\Salud, que los valida.
|
*/

return [

    'modo' => env('SALUD_MODO', 'local'),

    // Código del centro de salud. Obligatorio en modo local.
    'centro' => env('SALUD_CENTRO'),

    // Módulos activos, separados por comas en SALUD_MODULOS.
    'modulos' => array_values(array_filter(array_map(
        fn (string $m) => strtolower(trim($m)),
        explode(',', (string) env('SALUD_MODULOS', 'citas')),
    ))),

    /*
    | Clave de la red de centros (la misma en el central y en todos los centros de la red).
    | Sirve para que un paciente con CI tenga el mismo id en todos lados (ver Paciente).
    | Se genera una vez para toda la red: php -r "echo bin2hex(random_bytes(32));"
    */
    'red_clave' => env('SALUD_RED_CLAVE'),

    /*
    | Sincronización con el servidor central (solo modo local). Sin URL o sin token, el
    | centro funciona igual, solo que no sincroniza. El token lo da el central con
    | "php artisan salud:sync-token CS-045".
    */
    'sync' => [
        'url' => env('SALUD_SYNC_URL'),
        'token' => env('SALUD_SYNC_TOKEN'),
        'timeout' => (int) env('SALUD_SYNC_TIMEOUT', 20),
        'lote' => 200,
    ],

    /*
    | Canales de aviso al paciente (SMS, WhatsApp…) activos en esta instalación, separados
    | por comas. Cada canal implementa App\Notificaciones\CanalNotificacion y se registra en
    | el Notificador. Vacío = sin avisos: el paciente ve su ficha en pantalla.
    */
    'notificaciones' => array_values(array_filter(array_map('trim', explode(',', (string) env('SALUD_NOTIFICACIONES', ''))))),

    /*
    | Catálogo de módulos disponibles: nombre => ServiceProvider.
    | Para agregar un módulo nuevo, regístralo aquí.
    */
    'catalogo' => [
        'citas' => CitasServiceProvider::class,
    ],

];
