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

];
