<?php

namespace Modulos\HistoriaClinica;

use App\Enums\Rol;
use App\Events\CitaAtendida;
use App\Models\Paciente;
use App\Models\User;
use App\Support\AccionesPaciente;
use App\Support\Cifras\PeriodoCifras;
use App\Support\Diagnostico;
use App\Support\MenuModulos;
use App\Support\Periodo;
use App\Support\Reportes;
use App\Support\Salud;
use App\Notificaciones\Notificador;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modulos\HistoriaClinica\Console\ImportarCie10;
use Modulos\HistoriaClinica\Console\ImportarOms;
use Modulos\HistoriaClinica\Console\ImportarSuplementos;
use Modulos\HistoriaClinica\Console\RecordarControles;
use Modulos\HistoriaClinica\database\seeders\Cie10Seeder;
use Modulos\HistoriaClinica\database\seeders\HistoriaDemoSeeder;
use Modulos\HistoriaClinica\database\seeders\SuplementosSeeder;
use Modulos\HistoriaClinica\Listeners\RegistrarAtencion;
use Modulos\HistoriaClinica\Models\Cie10;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Models\EsquemaSuplemento;
use Modulos\HistoriaClinica\Models\ReferenciaOms;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\Preconsultas;
use Modulos\HistoriaClinica\Services\RecordatorioControles;
use Modulos\HistoriaClinica\Services\ReporteEnfermeria;
use Modulos\HistoriaClinica\Services\ReportesClinicos;

/**
 * Módulo Historia Clínica: consultas con signos vitales, diagnósticos CIE-10 y receta.
 * Solo se carga si "historia" está en SALUD_MODULOS.
 *
 * Los datos clínicos no se sincronizan con el central: quedan en el centro, cifrados con
 * la clave de la aplicación (APP_KEY), y viajan solo en los respaldos cifrados.
 */
class HistoriaClinicaServiceProvider extends ServiceProvider
{
    /** Con menos códigos, el catálogo es el básico y conviene importar el oficial. */
    private const CIE10_COMPLETO = 1000;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/historia.php', 'historia');

        $this->app->tag([Cie10Seeder::class, SuplementosSeeder::class], 'salud.seeders-base');
        $this->app->tag([HistoriaDemoSeeder::class], 'salud.seeders-demo');
    }

    public function boot(MenuModulos $menu, AccionesPaciente $acciones, Reportes $reportes, Notificador $notificador): void
    {
        // Etapa 15: aviso el día antes del control prenatal, de puerperio o de crecimiento (solo en el centro).
        $notificador->registrarTipo(RecordatorioControles::TIPO, 'Controles materno-infantiles');
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('salud:recordar-controles')
            ->dailyAt('09:00')
            ->when(fn () => Salud::esLocal() && config('historia.recordar_controles') && app(Notificador::class)->activos() !== [])
            ->withoutOverlapping());

        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'historia');

        Gate::policy(Consulta::class, ConsultaPolicy::class);
        // La historia: médicos y enfermería del centro. Las consultas, solo los médicos.
        Gate::define('historia.acceder', fn (User $user) => ConsultaPolicy::personalDeSalud($user) !== null);
        Gate::define('historia.consultas', fn (User $user) => ConsultaPolicy::profesional($user) !== null);
        // Reportes (solo cifras, sin pacientes): profesionales y administrador del centro.
        Gate::define('historia.reportes', fn (User $user) => ConsultaPolicy::personalDeSalud($user) !== null
            || ($user->centro_id !== null && $user->tieneRol(Rol::AdminCentro)));

        Event::listen(CitaAtendida::class, RegistrarAtencion::class);

        Route::middleware(['web', 'auth'])
            ->prefix('historia')
            ->name('historia.')
            ->group(__DIR__.'/routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([ImportarCie10::class, ImportarOms::class, ImportarSuplementos::class, RecordarControles::class]);
        }

        $menu->registrar('historia', 'Historia clínica', 'Consultas, preconsulta y atención de enfermería, control prenatal, parto, puerperio, crecimiento y suplementos.', 'historia.inicio', 'historia.acceder');

        $reportes->registrar('historia.produccion', 'Consulta externa', 'Producción de consulta externa', 'Consultas nuevas y repetidas por grupo de edad y sexo, por servicio y por profesional.', 'historia.reportes.produccion', 'historia.reportes');
        $reportes->registrar('historia.morbilidad', 'Consulta externa', 'Morbilidad (CIE-10)', 'Diagnósticos más frecuentes por grupo de edad y sexo.', 'historia.reportes.morbilidad', 'historia.reportes');
        $reportes->registrar('historia.programas', 'Programas', 'Programas materno-infantiles', 'Controles prenatales (nuevos, antes del 5.º mes, 4.º control, hierro) y exámenes; partos y recién nacidos; puerperio; crecimiento del menor de 5 años con su estado nutricional, y suplementos.', 'historia.reportes.programas', 'historia.reportes');
        $reportes->registrar('historia.enfermeria', 'Enfermería', 'Atención de enfermería', 'Atenciones de enfermería nuevas y repetidas por grupo de edad y sexo, y procedimientos (curaciones, inyectables, nebulizaciones…).', 'historia.reportes.enfermeria', 'historia.reportes');
        $reportes->registrar('historia.vigilancia', 'Consulta externa', 'Vigilancia epidemiológica semanal', 'Casos de EDA, IRA, neumonía, dengue y otros eventos por semana epidemiológica.', 'historia.reportes.vigilancia', 'historia.reportes');

        // Consolidado municipal (Etapa 11): cifras que suben al central y se suman por municipio.
        $reportes->registrarConsolidado('historia.produccion', 'Consulta externa', 'Producción de consulta externa', 'Consultas nuevas y repetidas por grupo de edad y sexo, por centro y por servicio.',
            PeriodoCifras::MES, fn (string $centro, Periodo $p) => app(ReportesClinicos::class)->cifrasProduccion($centro, $p), 'historia::consolidado.produccion');
        $reportes->registrarConsolidado('historia.morbilidad', 'Consulta externa', 'Morbilidad (CIE-10)', 'Diagnósticos principales más frecuentes por grupo de edad, y por centro.',
            PeriodoCifras::MES, fn (string $centro, Periodo $p) => app(ReportesClinicos::class)->cifrasMorbilidad($centro, $p), 'historia::consolidado.morbilidad');
        $reportes->registrarConsolidado('historia.vigilancia', 'Consulta externa', 'Vigilancia epidemiológica semanal', 'Casos por evento y grupo de edad, y en qué centros aparecen.',
            PeriodoCifras::SEMANA, fn (string $centro, Periodo $p) => app(ReportesClinicos::class)->cifrasVigilancia($centro, $p), 'historia::consolidado.vigilancia');
        $reportes->registrarConsolidado('historia.programas', 'Programas', 'Programas materno-infantiles', 'Control prenatal, partos, puerperio, crecimiento con estado nutricional y suplementos, por centro.',
            PeriodoCifras::MES, fn (string $centro, Periodo $p) => app(ReportesClinicos::class)->programas($centro, $p), 'historia::consolidado.programas');
        $reportes->registrarConsolidado('historia.enfermeria', 'Enfermería', 'Atención de enfermería', 'Atenciones de enfermería por grupo de edad y sexo, y procedimientos, por centro.',
            PeriodoCifras::MES, fn (string $centro, Periodo $p) => app(ReporteEnfermeria::class)->cifras($centro, $p), 'historia::consolidado.enfermeria');

        // Enlace «Historia clínica» en el consultorio y en la ficha del paciente.
        $acciones->registrar(fn (Paciente $paciente, User $usuario, array $contexto = []) => ($contexto['modulo'] ?? null) !== 'historia'
            && Gate::forUser($usuario)->allows('historia.acceder')
            ? ['etiqueta' => 'Historia clínica', 'url' => route('historia.paciente', $paciente)]
            : null);

        // En la cola de enfermería de Citas (contexto 'preconsulta'): tomar la preconsulta y volver a la cola.
        $acciones->registrar(function (Paciente $paciente, User $usuario, array $contexto = []) {
            if (! isset($contexto['preconsulta']) || ! Gate::forUser($usuario)->allows('historia.acceder')) {
                return null;
            }

            return app(Preconsultas::class)->tomadaHoy($paciente->id, $usuario->centro_id)
                ? ['etiqueta' => 'Preconsulta tomada ✓', 'url' => route('historia.paciente', $paciente)]
                : ['etiqueta' => 'Tomar preconsulta', 'url' => route('historia.preconsultas.create', [$paciente, 'volver' => $contexto['preconsulta']])];
        });

        $this->callAfterResolving(Diagnostico::class, fn (Diagnostico $diagnostico) => $diagnostico->registrar(function () {
            if (! Schema::hasTable('hcl_cie10')) {
                return [];
            }

            $suplementos = Schema::hasTable('hcl_suplementos_esquema') ? EsquemaSuplemento::count() : 0;
            $codigos = Cie10::count();
            $oms = Schema::hasTable('hcl_oms_referencia') ? ReferenciaOms::count() : 0;

            return [['Tablas de crecimiento OMS', $oms > 0 ? Diagnostico::OK : Diagnostico::AVISO,
                $oms > 0 ? "{$oms} filas" : 'Sin cargar: los controles de crecimiento no tendrán puntaje Z. Importa las tablas: php artisan salud:oms archivo'],
                ['Esquema de suplementos', $suplementos > 0 ? Diagnostico::OK : Diagnostico::AVISO,
                    $suplementos > 0 ? "{$suplementos} dosis (revisa que sea el vigente del SEDES)" : 'Sin cargar: php artisan salud:suplementos archivo.csv'],
                ['Catálogo CIE-10', $codigos >= self::CIE10_COMPLETO ? Diagnostico::OK : Diagnostico::AVISO,
                    $codigos >= self::CIE10_COMPLETO
                        ? "{$codigos} códigos"
                        : "Solo el catálogo básico ({$codigos} códigos). Importa el oficial: php artisan salud:cie10 archivo.csv"]];
        }));
    }
}
