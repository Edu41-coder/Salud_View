<?php

/*
| Configuración del módulo Vacunas (config('vacunas.*')).
*/

return [

    // Días después de la edad indicada en que una dosis pendiente pasa a «atrasada».
    'dias_gracia' => (int) env('SALUD_VACUNAS_DIAS_GRACIA', 30),

    // Edad hasta la que un niño aparece en el seguimiento de dosis atrasadas (meses).
    'seguimiento_meses' => (int) env('SALUD_VACUNAS_SEGUIMIENTO_MESES', 60),

];
