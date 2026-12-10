<?php

/*
| Configuración del módulo Citas (se lee con config('citas.*')).
*/

return [

    // Cuántos días hacia adelante se generan los cupos de la agenda.
    'dias_agenda' => (int) env('SALUD_CITAS_DIAS_AGENDA', 14),

    /*
    | Hora de corte diaria: desde esta hora, los cupos en línea del día que nadie
    | reservó pasan a la ventanilla (presencial). El central deja de ofrecerlos
    | a la misma hora, así que no hace falta conexión para ponerse de acuerdo.
    */
    'hora_corte' => env('SALUD_CITAS_HORA_CORTE', '07:00'),

    /*
    | Avisos por SMS o WhatsApp (Etapa 14): al llamar un turno se avisa al paciente que está
    | esta cantidad de lugares después. 0 = sin este aviso.
    */
    'aviso_turnos_antes' => (int) env('SALUD_CITAS_AVISO_TURNOS', 3),

    /*
    | Reserva en línea (portal del paciente, servidor central): cuántas fichas pendientes
    | puede tener una persona a la vez, entre todos los centros y canales.
    */
    'en_linea' => [
        'max_activas' => (int) env('SALUD_CITAS_MAX_ACTIVAS', 3),
    ],

    /*
    | Clave HMAC con la que este centro firma y valida los QR de las citas (solo modo
    | local; en el central, las claves de cada centro se guardan cifradas en cit_claves_qr).
    | Se genera con "php artisan salud:qr-clave". Nunca se escribe en el código ni se sube a Git.
    | La anterior sigue validando los QR ya entregados mientras dura una rotación.
    */
    'qr' => [
        'clave' => env('SALUD_QR_KEY'),
        'clave_anterior' => env('SALUD_QR_KEY_ANTERIOR'),
    ],

];
