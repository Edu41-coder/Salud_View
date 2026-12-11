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

    /*
    | Control prenatal (Etapa 12): el primer control es «precoz» si la edad gestacional es
    | menor a estos días (140 = antes de las 20 semanas, antes del 5.º mes, como en el SNIS).
    */
    'prenatal_precoz_dias' => 140,

    /*
    | Materno-infantil (Etapa 15). Puerperio: días después del parto en que se registran sus
    | controles. Primer control de puerperio «precoz» si es en los primeros días indicados.
    */
    'puerperio_dias' => 42,
    'puerperio_precoz_dias' => 7,

    /*
    | Próximo control que se sugiere al registrar un control (el personal lo cambia si hace
    | falta). Cada fila: [hasta esta edad en días (null = en adelante), cada cuántos días].
    | Prenatal: por edad gestacional; crecimiento: por edad del niño. Revisa estos plazos con
    | la norma vigente y el programa del SEDES antes de usarlos.
    */
    'proximo_control' => [
        'prenatal' => [[196, 28], [252, 14], [null, 7]],
        'crecimiento' => [[365, 30], [730, 60], [null, 180]],
    ],

    /*
    | Aviso por SMS o WhatsApp el día antes del próximo control (Etapa 15), solo a quien
    | aceptó avisos. false para no enviarlos.
    */
    'recordar_controles' => env('SALUD_HISTORIA_RECORDAR_CONTROLES', true),

];
