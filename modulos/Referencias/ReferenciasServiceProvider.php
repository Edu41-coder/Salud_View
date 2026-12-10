<?php

namespace Modulos\Referencias;

use App\Casts\CifradoRed;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use App\Support\AccionesPaciente;
use App\Support\Cifras\PeriodoCifras;
use App\Support\Diagnostico;
use App\Support\MenuModulos;
use App\Support\Periodo;
use App\Support\PersonalDeSalud;
use App\Support\Reportes;
use App\Sync\EntidadSync;
use App\Sync\RegistroSync;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modulos\Referencias\database\seeders\ReferenciasDemoSeeder;
use Modulos\Referencias\Models\Contrarreferencia;
use Modulos\Referencias\Models\Referencia;
use Modulos\Referencias\Services\ReporteReferencias;

/**
 * Módulo Referencias (Etapa 13): hoja de referencia a otro establecimiento y su
 * contrarreferencia. Solo se carga si "referencias" está en SALUD_MODULOS; quitarlo no
 * afecta a los demás módulos.
 *
 * Es lo único clínico que viaja entre centros: la hoja (no la historia), con el
 * consentimiento del paciente y cifrada con la clave de la red (SALUD_RED_CLAVE).
 */
class ReferenciasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([ReferenciasDemoSeeder::class], 'salud.seeders-demo');
    }

    public function boot(MenuModulos $menu, AccionesPaciente $acciones, Reportes $reportes, RegistroSync $sync): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'referencias');

        Gate::define('referencias.acceder', fn (User $user) => PersonalDeSalud::de($user) !== null);
        Gate::define('referencias.reportes', fn (User $user) => PersonalDeSalud::de($user) !== null
            || ($user->centro_id !== null && $user->tieneRol(Rol::AdminCentro)));

        Route::middleware(['web', 'auth'])->prefix('referencias')->name('referencias.')->group(__DIR__.'/routes/web.php');

        // La referencia sube desde el origen y baja al destino (con su paciente); la
        // contrarreferencia sube desde quien la escribe y baja a los dos centros.
        $sync->registrar(EntidadSync::para(Referencia::class)->orden(60)->sube()
            ->baja(fn ($q, Centro $centro) => $q->where('centro_destino_id', $centro->id))
            ->excluir(['personal_id'])
            ->incluir(['paciente_id' => 'pacientes']));
        $sync->registrar(EntidadSync::para(Contrarreferencia::class)->orden(65)->sube()
            ->baja(fn ($q, Centro $centro) => $q->whereIn('referencia_id', fn ($r) => $r->select('id')->from('ref_referencias')
                ->where('centro_id', $centro->id)->orWhere('centro_destino_id', $centro->id)))
            ->excluir(['personal_id']));

        $menu->registrar('referencias', 'Referencias', 'Referir pacientes a otro establecimiento y recibir la contrarreferencia.', 'referencias.inicio', 'referencias.acceder');

        $reportes->registrar('referencias.resumen', 'Referencias', 'Referencia y contrarreferencia', 'Referencias enviadas y recibidas, por prioridad y destino, y cuántas volvieron con contrarreferencia.', 'referencias.reporte', 'referencias.reportes');
        $reportes->registrarConsolidado('referencias.resumen', 'Referencias', 'Referencia y contrarreferencia', 'Referencias enviadas y recibidas por centro, prioridad y destino.',
            PeriodoCifras::MES, fn (string $centro, Periodo $p) => app(ReporteReferencias::class)->cifras($centro, $p), 'referencias::consolidado.referencias');

        $acciones->registrar(fn (Paciente $paciente, User $usuario) => Gate::forUser($usuario)->allows('referencias.acceder')
            ? ['etiqueta' => 'Referir', 'url' => route('referencias.create', $paciente)]
            : null);

        $this->callAfterResolving(Diagnostico::class, fn (Diagnostico $diagnostico) => $diagnostico->registrar(fn () => [[
            'Referencias: clave de la red', CifradoRed::disponible() ? Diagnostico::OK : Diagnostico::ERROR,
            CifradoRed::disponible() ? 'Configurada' : 'Falta SALUD_RED_CLAVE: sin ella no se pueden guardar referencias',
        ]]));
    }
}
