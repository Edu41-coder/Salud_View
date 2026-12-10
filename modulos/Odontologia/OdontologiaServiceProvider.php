<?php

namespace Modulos\Odontologia;

use App\Enums\Profesion;
use App\Enums\Rol;
use App\Models\Paciente;
use App\Models\User;
use App\Support\AccionesPaciente;
use App\Support\Cifras\PeriodoCifras;
use App\Support\MenuModulos;
use App\Support\Periodo;
use App\Support\PersonalDeSalud;
use App\Support\Reportes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modulos\Odontologia\database\seeders\OdontologiaDemoSeeder;
use Modulos\Odontologia\Services\ReporteOdontologia;

/**
 * Módulo Odontología (Etapa 13): odontograma por pieza y cara, procedimientos e índices
 * CPO-D y ceo-d. Solo se carga si "odontologia" está en SALUD_MODULOS; quitarlo no afecta
 * a los demás módulos. Sus datos no se sincronizan (quedan en el centro), salvo las cifras
 * del reporte para el consolidado municipal.
 */
class OdontologiaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([OdontologiaDemoSeeder::class], 'salud.seeders-demo');
    }

    public function boot(MenuModulos $menu, AccionesPaciente $acciones, Reportes $reportes): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'odontologia');

        // Ven los odontogramas médicos y enfermería del centro; los registra el odontólogo
        // (personal de salud con profesión odontología).
        Gate::define('odontologia.acceder', fn (User $user) => PersonalDeSalud::de($user) !== null);
        Gate::define('odontologia.registrar', fn (User $user) => PersonalDeSalud::de($user)?->profesion === Profesion::Odontologia);
        Gate::define('odontologia.reportes', fn (User $user) => PersonalDeSalud::de($user) !== null
            || ($user->centro_id !== null && $user->tieneRol(Rol::AdminCentro)));

        Route::middleware(['web', 'auth'])->prefix('odontologia')->name('odontologia.')->group(__DIR__.'/routes/web.php');

        $menu->registrar('odontologia', 'Odontología', 'Odontograma, procedimientos e índices CPO-D y ceo-d.', 'odontologia.inicio', 'odontologia.acceder');

        $reportes->registrar('odontologia.atencion', 'Odontología', 'Atención odontológica', 'Atenciones nuevas y repetidas por edad, procedimientos e índices CPO-D y ceo-d.', 'odontologia.reporte', 'odontologia.reportes');
        $reportes->registrarConsolidado('odontologia.atencion', 'Odontología', 'Atención odontológica', 'Atenciones, procedimientos e índices CPO-D y ceo-d, por centro.',
            PeriodoCifras::MES, fn (string $centro, Periodo $p) => app(ReporteOdontologia::class)->cifras($centro, $p), 'odontologia::consolidado.atencion');

        $acciones->registrar(fn (Paciente $paciente, User $usuario) => Gate::forUser($usuario)->allows('odontologia.acceder')
            ? ['etiqueta' => 'Odontograma', 'url' => route('odontologia.paciente', $paciente)]
            : null);
    }
}
