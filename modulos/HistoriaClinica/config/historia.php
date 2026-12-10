<?php

/*
| Configuración del módulo Historia Clínica (config('historia.*')).
*/

return [

    /*
    | Eventos de vigilancia epidemiológica del reporte semanal (Etapa 10), con sus códigos
    | CIE-10. Un rango «A00-A09» toma las categorías de tres caracteres entre ambas; un
    | código («B57», «U07.1») toma ese código y sus subcategorías. Revisa la lista con la
    | del formulario vigente del SNIS de tu departamento y ajústala aquí.
    */
    'vigilancia' => [
        'Enfermedad diarreica aguda (EDA)' => ['A00-A09'],
        'Infección respiratoria aguda (IRA) sin neumonía' => ['J00-J06', 'J20-J22'],
        'Neumonía' => ['J12-J18'],
        'Dengue' => ['A90-A91', 'A97'],
        'Chikungunya y zika' => ['A92.0', 'A92.5', 'U06'],
        'Malaria' => ['B50-B54'],
        'Enfermedad de Chagas' => ['B57'],
        'Leishmaniasis' => ['B55'],
        'Tuberculosis' => ['A15-A19'],
        'Sarampión y rubéola' => ['B05-B06'],
        'Hepatitis viral' => ['B15-B19'],
        'Rabia humana' => ['A82'],
        'COVID-19' => ['U07.1', 'U07.2'],
    ],

    /* Causas que muestra en pantalla el reporte de morbilidad (el CSV las trae todas). */
    'morbilidad_en_pantalla' => 20,

];
