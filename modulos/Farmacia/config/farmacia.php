<?php

return [
    // Días antes del vencimiento en que un lote aparece como «por vencer».
    'dias_alerta_vencimiento' => (int) env('SALUD_FARMACIA_DIAS_ALERTA', 90),
];
