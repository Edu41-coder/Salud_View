<?php

namespace Modulos\HistoriaClinica\database\seeders;

use Illuminate\Database\Seeder;
use Modulos\HistoriaClinica\Services\ImportadorCie10;

/**
 * Catálogo CIE-10 básico (diagnósticos frecuentes del primer nivel). Dato base, también en
 * producción. El catálogo oficial completo se carga con "php artisan salud:cie10 archivo.csv".
 */
class Cie10Seeder extends Seeder
{
    public function run(ImportadorCie10 $importador): void
    {
        $importador->importar(ImportadorCie10::CATALOGO_BASICO);
    }
}
