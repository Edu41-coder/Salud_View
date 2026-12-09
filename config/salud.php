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

    // Clave HMAC del centro para firmar y validar QR (Etapa 4).
    'qr_clave' => env('SALUD_QR_KEY'),

    /*
    | Catálogo de módulos disponibles: nombre => ServiceProvider.
    | Para agregar un módulo nuevo, regístralo aquí.
    */
    'catalogo' => [
        'citas' => CitasServiceProvider::class,
    ],

];
