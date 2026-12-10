<?php

namespace Modulos\Farmacia\database\seeders;

use Illuminate\Database\Seeder;
use Modulos\Farmacia\Services\ImportadorLiname;

/**
 * Catálogo básico de medicamentos (los más usados en el primer nivel, sin código LINAME).
 * Dato base, también en producción. La LINAME completa se carga con "php artisan salud:liname".
 */
class MedicamentosSeeder extends Seeder
{
    public function run(ImportadorLiname $importador): void
    {
        $importador->importar(ImportadorLiname::CATALOGO_BASICO);
    }
}
