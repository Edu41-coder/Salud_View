<?php

use Modulos\Citas\CitasServiceProvider;
use Modulos\Farmacia\FarmaciaServiceProvider;
use Modulos\HistoriaClinica\HistoriaClinicaServiceProvider;
use Modulos\Odontologia\OdontologiaServiceProvider;
use Modulos\Referencias\ReferenciasServiceProvider;
use Modulos\Vacunas\VacunasServiceProvider;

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
    | Avisos al paciente (Etapa 14): horario en que pueden salir (fuera de él esperan a la
    | mañana) y datos de cada canal. Ver App\Notificaciones\Notificador y docs/INSTALACION.md.
    */
    'avisos' => [
        'horario' => [env('SALUD_AVISOS_DESDE', '08:00'), env('SALUD_AVISOS_HASTA', '20:00')],
        'sms' => [
            'formato' => env('SALUD_SMS_FORMATO', 'android'),   // android (SMS Gateway for Android) o json
            'url' => env('SALUD_SMS_URL'),
            'usuario' => env('SALUD_SMS_USUARIO'),
            'clave' => env('SALUD_SMS_CLAVE'),
        ],
        'whatsapp' => [
            'token' => env('SALUD_WHATSAPP_TOKEN'),
            'numero_id' => env('SALUD_WHATSAPP_NUMERO_ID'),
            'plantilla' => env('SALUD_WHATSAPP_PLANTILLA', 'aviso_salud'),
            'idioma' => env('SALUD_WHATSAPP_IDIOMA', 'es'),
            'version' => env('SALUD_WHATSAPP_VERSION', 'v21.0'),
        ],
    ],

    /*
    | Respaldo diario de la base de datos (php artisan salud:respaldo, programado a las 23:00).
    | La carpeta debe estar fuera de htdocs; mejor en otro disco. La clave cifra los
    | respaldos: sin ella no se pueden restaurar, así que se guarda también fuera del equipo
    | (en papel, en un sobre cerrado). Se genera con "php artisan salud:respaldo --generar-clave".
    */
    'respaldo' => [
        'carpeta' => env('SALUD_RESPALDO_CARPETA', storage_path('respaldos')),
        'clave' => env('SALUD_RESPALDO_CLAVE'),
        'dias' => (int) env('SALUD_RESPALDO_DIAS', 30),
        'hora' => env('SALUD_RESPALDO_HORA', '23:00'),
        // Rutas de las herramientas; vacías = las de XAMPP o las del PATH.
        'mysqldump' => env('SALUD_RESPALDO_MYSQLDUMP'),
        'mysql' => env('SALUD_RESPALDO_MYSQL'),
    ],

    /*
    | Catálogo de módulos disponibles: nombre => ServiceProvider.
    | Para agregar un módulo nuevo, regístralo aquí.
    */
    'catalogo' => [
        'citas' => CitasServiceProvider::class,
        'historia' => HistoriaClinicaServiceProvider::class,
        'farmacia' => FarmaciaServiceProvider::class,
        'odontologia' => OdontologiaServiceProvider::class,
        'vacunas' => VacunasServiceProvider::class,
        'referencias' => ReferenciasServiceProvider::class,
    ],

];
