<?php

namespace Modulos\Vacunas;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use App\Notificaciones\Notificador;
use App\Support\AccionesPaciente;
use App\Support\Cifras\PeriodoCifras;
use App\Support\Diagnostico;
use App\Support\MenuModulos;
use App\Support\Periodo;
use App\Support\PersonalDeSalud;
use App\Support\Reportes;
use App\Support\Salud;
use App\Sync\EntidadSync;
use App\Sync\RegistroSync;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modulos\Vacunas\Console\ImportarEsquema;
use Modulos\Vacunas\Console\RecordarVacunas;
use Modulos\Vacunas\database\seeders\EsquemaSeeder;
use Modulos\Vacunas\database\seeders\VacunasDemoSeeder;
use Modulos\Vacunas\Models\Dosis;
use Modulos\Vacunas\Models\EsquemaDosis;
use Modulos\Vacunas\Services\RecordatorioVacunas;
use Modulos\Vacunas\Services\ReporteVacunas;

/**
 * Módulo Vacunas (Etapa 13): carnet de vacunas según el esquema del PAI, seguimiento de
 * dosis atrasadas y dosis aplicadas para el SNIS. Solo se carga si "vacunas" está en
 * SALUD_MODULOS; quitarlo no afecta a los demás módulos.
 *
 * Las dosis se comparten por el central con los demás centros del mismo municipio: si el
 * niño se vacuna en otro centro, su carnet está completo en todos.
 */
class VacunasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/vacunas.php', 'vacunas');

        $this->app->tag([EsquemaSeeder::class], 'salud.seeders-base');
        $this->app->tag([VacunasDemoSeeder::class], 'salud.seeders-demo');
    }

    public function boot(MenuModulos $menu, AccionesPaciente $acciones, Reportes $reportes, RegistroSync $sync, Notificador $notificador): void
    {
        // Aviso a la familia por SMS o WhatsApp (Etapa 14): los lunes, solo en el centro.
        $notificador->registrarTipo(RecordatorioVacunas::TIPO, 'Vacunas pendientes');
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('salud:recordar-vacunas')
            ->weeklyOn(1, '09:00')
            ->when(fn () => Salud::esLocal() && app(Notificador::class)->activos() !== [])
            ->withoutOverlapping());

        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'vacunas');

        // Médicos y enfermería del centro; los reportes (solo cifras), también su administrador.
        Gate::define('vacunas.acceder', fn (User $user) => PersonalDeSalud::de($user) !== null);
        Gate::define('vacunas.reportes', fn (User $user) => PersonalDeSalud::de($user) !== null
            || ($user->centro_id !== null && $user->tieneRol(Rol::AdminCentro)));

        Route::middleware(['web', 'auth'])->prefix('vacunas')->name('vacunas.')->group(__DIR__.'/routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([ImportarEsquema::class, RecordarVacunas::class]);
        }

        // Dosis: suben del centro que las registra y bajan a los centros del mismo municipio,
        // con su paciente.
        $sync->registrar(EntidadSync::para(Dosis::class)->orden(60)->sube()
            ->baja(fn ($q, Centro $centro) => $q->whereIn('centro_id', fn ($c) => $c->select('id')->from('centros')
                ->where('departamento', $centro->departamento)->where('municipio', $centro->municipio)))
            ->excluir(['personal_id'])
            ->incluir(['paciente_id' => 'pacientes']));

        $menu->registrar('vacunas', 'Vacunas', 'Carnet de vacunas, seguimiento de dosis atrasadas y dosis aplicadas.', 'vacunas.inicio', 'vacunas.acceder');

        $reportes->registrar('vacunas.dosis', 'Vacunas', 'Dosis aplicadas', 'Dosis aplicadas por vacuna, dosis y grupo de edad.', 'vacunas.reporte', 'vacunas.reportes');
        $reportes->registrarConsolidado('vacunas.dosis', 'Vacunas', 'Dosis aplicadas', 'Dosis aplicadas por vacuna, dosis y grupo de edad, y por centro.',
            PeriodoCifras::MES, fn (string $centro, Periodo $p) => app(ReporteVacunas::class)->dosis($centro, $p), 'vacunas::consolidado.dosis');

        $acciones->registrar(fn (Paciente $paciente, User $usuario) => Gate::forUser($usuario)->allows('vacunas.acceder')
            ? ['etiqueta' => 'Carnet de vacunas', 'url' => route('vacunas.carnet', $paciente)]
            : null);

        $this->callAfterResolving(Diagnostico::class, fn (Diagnostico $diagnostico) => $diagnostico->registrar(function () {
            if (! Schema::hasTable('vac_esquema')) {
                return [];
            }
            $dosis = EsquemaDosis::count();

            return [['Esquema de vacunación', $dosis > 0 ? Diagnostico::OK : Diagnostico::ERROR,
                $dosis > 0 ? "{$dosis} dosis (revisa que sea el vigente del PAI)" : 'Vacío: cárgalo con php artisan salud:pai']];
        }));
    }
}
