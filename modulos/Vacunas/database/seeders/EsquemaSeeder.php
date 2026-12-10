<?php

namespace Modulos\Vacunas\database\seeders;

use Illuminate\Database\Seeder;
use Modulos\Vacunas\Models\EsquemaDosis;
use Modulos\Vacunas\Services\ImportadorEsquema;

/**
 * Esquema de vacunación de referencia (dato base). Revísalo con el PAI del SEDES y, si
 * cambia, cárgalo con salud:pai archivo.csv.
 */
class EsquemaSeeder extends Seeder
{
    public function run(): void
    {
        if (! EsquemaDosis::query()->exists()) {
            app(ImportadorEsquema::class)->importar();
        }
    }
}
