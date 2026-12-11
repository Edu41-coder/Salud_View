<?php

namespace Modulos\HistoriaClinica\database\seeders;

use Illuminate\Database\Seeder;
use Modulos\HistoriaClinica\Models\EsquemaSuplemento;
use Modulos\HistoriaClinica\Services\ImportadorSuplementos;

/**
 * Esquema de suplementos de referencia (dato base). Si ya hay uno cargado no lo toca: el
 * centro pudo importar el vigente con salud:suplementos.
 */
class SuplementosSeeder extends Seeder
{
    public function run(): void
    {
        if (! EsquemaSuplemento::query()->exists()) {
            app(ImportadorSuplementos::class)->importar();
        }
    }
}
