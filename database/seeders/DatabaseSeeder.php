<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Datos base: necesarios en todas las instalaciones.
        $this->call([RolesSeeder::class, ServiciosSeeder::class]);

        // Datos base de los módulos activos (registrados con la etiqueta salud.seeders-base).
        $this->call(array_map(fn (object $s) => $s::class, iterator_to_array(app()->tagged('salud.seeders-base'))));

        // Centro de demostración: nunca en producción.
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
