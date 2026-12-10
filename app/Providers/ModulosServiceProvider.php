<?php

namespace App\Providers;

use App\Support\AccionesPaciente;
use App\Support\MenuModulos;
use App\Support\Reportes;
use App\Support\Salud;
use Illuminate\Support\ServiceProvider;

/**
 * Registra los ServiceProviders de los módulos activos en SALUD_MODULOS.
 * Los módulos inactivos no cargan rutas, vistas, migraciones ni jobs.
 */
class ModulosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Valida el modo y el centro al arrancar, para fallar con un mensaje claro.
        Salud::modo();
        Salud::centro();

        $this->app->singleton(MenuModulos::class);
        $this->app->singleton(AccionesPaciente::class);
        $this->app->singleton(Reportes::class);

        foreach (Salud::proveedoresDeModulos() as $proveedor) {
            $this->app->register($proveedor);
        }
    }
}
