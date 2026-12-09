<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Datos base: necesarios en todas las instalaciones.
        $this->call([RolesSeeder::class, ServiciosSeeder::class]);

        // Centro de demostración: nunca en producción.
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
