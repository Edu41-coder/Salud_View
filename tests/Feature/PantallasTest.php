<?php

namespace Tests\Feature;

use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Consultorio;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Servicio;
use App\Models\User;
use App\Notificaciones\Notificador;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\ServiciosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\ClaveQr;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\ReservadorCitas;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Models\Receta;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Models\AtencionEnfermeria;
use Modulos\HistoriaClinica\Models\ControlCrecimiento;
use Modulos\HistoriaClinica\Models\Embarazo;
use Modulos\Odontologia\Models\Atencion;
use Modulos\Referencias\Models\Referencia;
use Modulos\Vacunas\Models\Dosis;
use Tests\TestCase;

/**
 * Abre todas las pantallas con los datos de demostración, para detectar errores en las vistas.
 */
class PantallasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // El centro de demostración es CS-001: así se crean también sus citas con QR.
        config(['salud.centro' => 'CS-001']);
        $this->seed([RolesSeeder::class, ServiciosSeeder::class, DemoSeeder::class]);
    }

    public function test_pantallas_del_administrador_del_centro(): void
    {
        $this->actingAs(User::where('usuario', 'admin.centro')->sole());

        $urls = [
            route('inicio'),
            route('pacientes.index'), route('pacientes.create'),
            route('pacientes.show', Paciente::first()), route('pacientes.edit', Paciente::first()),
            route('personal.index'), route('personal.create'), route('personal.edit', Personal::first()),
            route('consultorios.index'), route('consultorios.create'), route('consultorios.edit', Consultorio::first()),
            route('centro-servicios.index'), route('centro-servicios.create'), route('centro-servicios.edit', CentroServicio::first()),
            route('usuarios.index'), route('usuarios.create'),
            route('usuarios.edit', User::where('usuario', 'dra.mamani')->sole()),
            route('citas.inicio'), route('citas.horarios.index'), route('citas.horarios.create'),
            route('citas.horarios.edit', Horario::first()),
            route('citas.agenda.index'), route('citas.agenda.index', ['fecha' => today()->addDays(30)->toDateString()]),
            route('citas.bloqueos.index'), route('citas.bloqueos.create'),
            route('citas.feriados.index'),
            route('citas.ventanilla.index'), route('citas.ventanilla.index', ['q' => 'a']),
            route('citas.ventanilla.paciente', Paciente::first()),
            route('citas.consultorio.index'), route('citas.consultorio.index', ['personal_id' => Personal::first()->id]),
            route('citas.pantalla.index'), route('citas.pantalla.estado'),
            route('citas.qr.index'), route('citas.reservas.index'),
            route('sincronizacion.index'), route('avisos.index'),
            route('citas.reservas.comprobante', Cita::firstOrFail()),
            route('citas.encuesta.index'), route('citas.metricas.index'),
            route('citas.metricas.index', ['desde' => today()->subDays(7)->toDateString(), 'hasta' => today()->addDays(7)->toDateString()]),
            route('citas.reservas.create', [Paciente::first(), 'servicio_id' => Servicio::where('codigo', 'MGEN')->value('id')]),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        // Avisos (Etapa 14): con un canal activo y uno en la cola.
        config(['salud.notificaciones' => ['simulado']]);
        $paciente = Paciente::first();
        $paciente->update(['celular' => '71234567', 'acepta_avisos' => true]);
        app(Notificador::class)->avisar($paciente, 'citas.recordatorio', 'pantalla', 'Hola', null, User::where('usuario', 'admin.centro')->value('centro_id'));
        $this->get(route('avisos.index'))->assertOk()->assertSee('Recordatorio de ficha')->assertDontSee('71234567');
        $this->get(route('pacientes.edit', $paciente))->assertOk()->assertSee('Acepta recibir avisos');
    }

    public function test_pantallas_del_administrador_central(): void
    {
        $this->actingAs(User::where('usuario', 'admin')->sole());

        foreach ([
            route('inicio'),
            route('admin.centros.index'), route('admin.centros.create'), route('admin.centros.edit', Centro::first()),
            route('admin.servicios.index'), route('admin.servicios.create'), route('admin.servicios.edit', Servicio::first()),
            route('usuarios.index'), route('usuarios.create'),
            route('usuarios.edit', User::where('usuario', 'ventanilla')->sole()),
            route('citas.feriados.index'), route('citas.feriados.create'),
            route('citas.metricas.index'), route('citas.metricas.index', ['centro' => Centro::where('codigo', 'CS-001')->value('id')]),
            route('avisos.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pantallas_del_portal_del_paciente(): void
    {
        // El portal vive en el central: los mismos datos, vistos como servidor central.
        $centro = Centro::where('codigo', 'CS-001')->sole();
        ClaveQr::create(['centro_id' => $centro->id, 'clave' => config('citas.qr.clave')]);
        config(['salud.modo' => 'central', 'salud.centro' => null]);
        $paciente = Cita::with('paciente')->firstOrFail()->paciente;

        $this->get(route('citas.portal.inicio'))->assertOk();
        $this->travel(3)->seconds();
        $this->post(route('citas.portal.identificar'), [
            'ci' => $paciente->ci, 'ci_complemento' => $paciente->ci_complemento,
            'fecha_nacimiento' => $paciente->fecha_nacimiento->toDateString(), 'captcha' => (string) session('captcha.portal.respuesta'),
        ])->assertRedirect(route('citas.portal.citas'));

        $cupo = app(ReservadorCitas::class)->libres()->with('servicio')->orderBy('fecha')->orderBy('hora')->firstOrFail();
        $cita = Cita::where('paciente_id', $paciente->id)->firstOrFail();

        foreach ([
            route('citas.portal.citas'),
            route('citas.portal.reservar'),
            route('citas.portal.reservar', ['centro' => $centro->id]),
            route('citas.portal.reservar', ['centro' => $centro->id, 'servicio' => $cupo->servicio_id]),
            route('citas.portal.confirmar', ['cupo' => $cupo->id]),
            route('citas.portal.comprobante', $cita),
            route('citas.portal.imagen', $cita),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pantallas_de_ventanilla_consultorio_y_pantalla(): void
    {
        $this->actingAs(User::where('usuario', 'ventanilla')->sole())->get(route('citas.ventanilla.index'))->assertOk();
        $this->actingAs(User::where('usuario', 'dra.mamani')->sole())->get(route('citas.consultorio.index'))->assertOk()->assertSee('Rosa Mamani Quispe');
        $this->actingAs(User::where('usuario', 'pantalla')->sole())->get(route('citas.pantalla.index'))->assertOk();
    }

    public function test_pantallas_de_la_historia_clinica(): void
    {
        $this->actingAs(User::where('usuario', 'dra.mamani')->sole());
        $consulta = Consulta::with('paciente')->where('estado', EstadoConsulta::Cerrada)->firstOrFail();
        $this->post(route('historia.consultas.store', $consulta->paciente))->assertRedirect();
        $borrador = Consulta::where('estado', EstadoConsulta::Borrador)->sole();

        foreach ([
            route('historia.inicio'), route('historia.inicio', ['q' => 'a']),
            route('historia.paciente', $consulta->paciente), route('historia.antecedentes.edit', $consulta->paciente),
            route('historia.consultas.show', $consulta), route('historia.consultas.receta', $consulta),
            route('historia.consultas.edit', $borrador),
            route('pacientes.show', $consulta->paciente),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pantallas_de_enfermeria(): void
    {
        $this->actingAs(User::where('usuario', 'enf.ticona')->sole());
        $embarazo = Embarazo::with('paciente')->where('estado', Embarazo::EN_CURSO)->firstOrFail();
        $nino = ControlCrecimiento::with('paciente')->firstOrFail()->paciente;
        $atencion = AtencionEnfermeria::firstOrFail();

        $this->get(route('historia.inicio'))->assertOk()->assertSee('Preconsultas de hoy')->assertDontSee('Consultas sin cerrar');

        foreach ([
            route('inicio'), route('historia.inicio', ['q' => 'a']),
            route('historia.paciente', $embarazo->paciente), route('historia.paciente', $nino),
            route('historia.preconsultas.create', $nino),
            route('historia.embarazos.show', $embarazo), route('historia.crecimiento', $nino),
            route('historia.reportes.programas'), route('historia.reportes.enfermeria'),
            route('historia.enfermeria.create', $nino), route('historia.enfermeria.show', $atencion),
            route('historia.enfermeria.edit', AtencionEnfermeria::whereDate('atendida_en', today())->firstOrFail()),
            route('historia.preconsultas.create', [$nino, 'volver' => route('citas.enfermeria.index')]),
            route('citas.inicio'), route('citas.enfermeria.index'),
            // Etapa 15: parto y puerperio (Noemí), suplementos y seguimiento.
            route('historia.embarazos.show', Embarazo::has('parto')->firstOrFail()),
            route('historia.suplementos', $nino), route('historia.seguimiento'), route('historia.seguimiento', ['tipo' => 'suplemento']),
            route('historia.reportes.programas', ['formato' => 'csv']),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Una paciente sin embarazo en curso: formulario de captación.
        $mujer = Paciente::where('sexo', 'F')->whereNotIn('id', Embarazo::select('paciente_id'))->firstOrFail();
        $this->get(route('historia.embarazos.create', $mujer))->assertOk();

        $this->get(route('historia.consultas.show', Consulta::firstOrFail()))->assertForbidden();

        // En Citas, enfermería tiene su cola del día (Etapa 18); farmacia no usa ninguna pantalla.
        $this->get(route('inicio'))->assertSee(route('citas.inicio'));
        $this->get(route('citas.inicio'))->assertSee('Cola para enfermería')->assertDontSee('Ventanilla');
        $this->actingAs(User::where('usuario', 'farmacia')->sole())->get(route('inicio'))->assertDontSee(route('citas.inicio'));
        $this->actingAs(User::where('usuario', 'ventanilla')->sole())->get(route('inicio'))->assertSee(route('citas.inicio'));
    }

    public function test_pantallas_de_la_farmacia(): void
    {
        $receta = Receta::firstOrFail();
        $lote = Lote::firstOrFail();

        foreach (['farmacia', 'admin.centro'] as $usuario) {
            $this->actingAs(User::where('usuario', $usuario)->sole());

            foreach ([
                route('farmacia.inicio'),
                route('farmacia.recetas.index'), route('farmacia.recetas.index', ['todas' => 1, 'q' => 'a']),
                route('farmacia.recetas.show', $receta),
                route('farmacia.recetas.create'), route('farmacia.recetas.create', ['q' => 'a']),
                route('farmacia.recetas.create', ['paciente' => $receta->paciente_id]),
                route('farmacia.existencias.index'), route('farmacia.existencias.index', ['todos' => 1]),
                route('farmacia.existencias.kardex', $lote->medicamento_id),
                route('farmacia.ingresos.create'),
                route('farmacia.medicamentos.index'), route('farmacia.medicamentos.create'),
                route('farmacia.medicamentos.edit', $lote->medicamento_id),
                route('pacientes.index'),
            ] as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_pantallas_de_los_reportes(): void
    {
        $clinicos = [
            route('historia.reportes.produccion'), route('historia.reportes.produccion', ['desde' => today()->subMonth()->startOfMonth()->toDateString(), 'hasta' => today()->toDateString()]),
            route('historia.reportes.morbilidad'), route('historia.reportes.morbilidad', ['todos' => 1]),
            route('historia.reportes.vigilancia'), route('historia.reportes.vigilancia', ['semana' => '2026-01']),
            route('historia.reportes.enfermeria'), route('historia.reportes.enfermeria', ['formato' => 'csv']),
            route('historia.reportes.programas'), route('historia.reportes.programas', ['desde' => today()->subYear()->addDay()->toDateString(), 'hasta' => today()->toDateString()]),
        ];
        $porUsuario = [
            'dra.mamani' => $clinicos,
            'admin.centro' => [...$clinicos, route('farmacia.reporte'), route('citas.metricas.index')],
            'farmacia' => [route('farmacia.reporte'), route('farmacia.reporte', ['desde' => '2026-01-01', 'hasta' => '2026-12-31'])],
        ];

        foreach ($porUsuario as $usuario => $urls) {
            $this->actingAs(User::where('usuario', $usuario)->sole());
            $this->get(route('inicio'))->assertOk()->assertSee(route('reportes.index'));
            $this->get(route('reportes.index'))->assertOk();

            foreach ($urls as $url) {
                $this->get($url)->assertOk();
            }
        }

        // La morbilidad de demostración tiene cifras.
        $this->actingAs(User::where('usuario', 'dra.mamani')->sole())
            ->get(route('historia.reportes.morbilidad', ['desde' => today()->subDays(45)->toDateString(), 'hasta' => today()->toDateString()]))
            ->assertSee('A09');
    }

    public function test_pantallas_de_vacunas_odontologia_y_referencias(): void
    {
        $atencion = Atencion::with('paciente')->firstOrFail();
        $vacunado = Dosis::with('paciente')->firstOrFail()->paciente;
        $recibida = Referencia::whereNotNull('centro_destino_id')->where('origen', '!=', 'CS-001')->firstOrFail();
        $enviadas = Referencia::where('origen', 'CS-001')->get();
        $this->assertNotEmpty($enviadas);

        // Enfermería: carnet de vacunas, ve el odontograma (sin registrar) y refiere.
        $this->actingAs(User::where('usuario', 'enf.ticona')->sole());
        $this->get(route('historia.paciente', $vacunado))->assertOk()->assertSee('Carnet de vacunas');
        foreach ([
            route('vacunas.inicio'), route('vacunas.inicio', ['q' => 'a']), route('vacunas.carnet', $vacunado),
            route('odontologia.inicio'), route('odontologia.paciente', $atencion->paciente), route('odontologia.atenciones.show', $atencion),
            route('referencias.inicio'), route('referencias.inicio', ['q' => 'a']), route('referencias.create', $vacunado),
            route('referencias.show', $recibida), route('referencias.imprimir', $recibida),
            ...$enviadas->flatMap(fn (Referencia $r) => [route('referencias.show', $r), route('referencias.imprimir', $r)]),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('odontologia.atenciones.create', $atencion->paciente))->assertForbidden();

        // Odontólogo: nueva atención (con el odontograma anterior) y corrección.
        $this->actingAs(User::where('usuario', 'dr.choque')->sole());
        $this->get(route('odontologia.atenciones.create', $atencion->paciente))->assertOk();
        $this->get(route('odontologia.atenciones.create', $vacunado))->assertOk();

        // Reportes de los tres módulos.
        $this->actingAs(User::where('usuario', 'admin.centro')->sole());
        foreach ([route('vacunas.reporte'), route('odontologia.reporte'), route('referencias.reporte'),
            route('vacunas.reporte', ['formato' => 'csv']), route('odontologia.reporte', ['formato' => 'csv']), route('referencias.reporte', ['formato' => 'csv'])] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_el_menu_muestra_solo_lo_que_cada_rol_puede_usar(): void
    {
        $this->actingAs(User::where('usuario', 'ventanilla')->sole())
            ->get(route('inicio'))
            ->assertSee('Pacientes')
            ->assertDontSee('Consultorios')
            ->assertDontSee('Catálogo de servicios');
    }
}
