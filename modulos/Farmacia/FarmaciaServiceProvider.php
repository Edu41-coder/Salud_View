<?php

namespace Modulos\Farmacia;

use App\Enums\Rol;
use App\Events\RecetaEmitida;
use App\Models\User;
use App\Support\Cifras\PeriodoCifras;
use App\Support\Diagnostico;
use App\Support\MenuModulos;
use App\Support\Periodo;
use App\Support\Reportes;
use App\Support\Salud;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modulos\Farmacia\Console\ImportarLiname;
use Modulos\Farmacia\database\seeders\FarmaciaDemoSeeder;
use Modulos\Farmacia\database\seeders\MedicamentosSeeder;
use Modulos\Farmacia\Listeners\RecibirReceta;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Services\ReporteMovimiento;

/**
 * Módulo Farmacia: catálogo de medicamentos, existencias por lote y vencimiento, kárdex y
 * entrega de recetas (de la historia clínica o en papel). Solo se carga si "farmacia" está
 * en SALUD_MODULOS. Trabaja con la red local; no se sincroniza todavía con el central.
 */
class FarmaciaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/farmacia.php', 'farmacia');

        $this->app->tag([MedicamentosSeeder::class], 'salud.seeders-base');
        $this->app->tag([FarmaciaDemoSeeder::class], 'salud.seeders-demo');
    }

    public function boot(MenuModulos $menu, Reportes $reportes): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'farmacia');

        // Responsable de farmacia y administrador del centro.
        Gate::define('farmacia.operar', fn (User $user) => $user->centro_id !== null && $user->tieneRol(Rol::Farmacia, Rol::AdminCentro));

        Event::listen(RecetaEmitida::class, RecibirReceta::class);

        Route::middleware(['web', 'auth', 'can:farmacia.operar'])
            ->prefix('farmacia')
            ->name('farmacia.')
            ->group(__DIR__.'/routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([ImportarLiname::class]);
        }

        $menu->registrar('farmacia', 'Farmacia', 'Recetas por entregar, existencias por lote y vencimiento, ingresos y kárdex.', 'farmacia.inicio', 'farmacia.operar');

        $reportes->registrar('farmacia.movimiento', 'Farmacia', 'Movimiento de medicamentos', 'Saldo inicial, ingresos, entregas, bajas y saldo final por medicamento, con consumo promedio y demanda insatisfecha.', 'farmacia.reporte', 'farmacia.operar');

        // Consolidado municipal (Etapa 11): existencias y consumo de todos los centros.
        $reportes->registrarConsolidado('farmacia.movimiento', 'Farmacia', 'Movimiento de medicamentos', 'Existencias, consumo y meses de existencia por medicamento y por centro; demanda insatisfecha.',
            PeriodoCifras::MES, fn (string $centro, Periodo $p) => app(ReporteMovimiento::class)->cifras($centro, $p), 'farmacia::consolidado');

        // Revisión de la instalación: lotes vencidos que siguen en el inventario.
        $this->callAfterResolving(Diagnostico::class, fn (Diagnostico $diagnostico) => $diagnostico->registrar(function () {
            if (! Salud::esLocal() || ! Schema::hasTable('far_lotes')) {
                return [];
            }

            $vencidos = Lote::where('cantidad', '>', 0)->whereDate('vencimiento', '<', today())->count();

            return [['Farmacia: lotes vencidos', $vencidos ? Diagnostico::AVISO : Diagnostico::OK,
                $vencidos ? "{$vencidos} lotes vencidos con saldo: darlos de baja en Farmacia → Existencias" : 'Ninguno']];
        }));
    }
}
