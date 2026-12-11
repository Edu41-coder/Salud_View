<?php

namespace Modulos\Citas\Support;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Modulos\Citas\Models\Bloqueo;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Feriado;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Models\Turno;

/**
 * Pantallas del módulo Citas que muestra su página de inicio, con el permiso que pide cada
 * una. El menú solo ofrece «Citas» a quien puede abrir al menos una (p. ej. farmacia no usa
 * ninguna).
 */
final class PantallasCitas
{
    /** @var list<array{0: string, 1: ?class-string, 2: string, 3: string, 4: string}> permiso, modelo, ruta, título, descripción */
    public const TARJETAS = [
        ['ventanilla', Turno::class, 'citas.ventanilla.index', 'Ventanilla', 'Buscar al paciente y darle su ficha con número de turno.'],
        ['validarQr', Cita::class, 'citas.qr.index', 'Validar cita con QR', 'Lector USB, cámara o código corto. Funciona sin internet.'],
        ['viewAny', Cita::class, 'citas.reservas.index', 'Citas reservadas', 'Reservas para otro día con comprobante y QR.'],
        ['enfermeria', Turno::class, 'citas.enfermeria.index', 'Cola para enfermería', 'Pacientes en espera de cada consultorio, para tomar la preconsulta en orden.'],
        ['consultorio', Turno::class, 'citas.consultorio.index', 'Consultorio', 'Llamar, atender y cerrar los turnos de la cola.'],
        ['pantalla', Turno::class, 'citas.pantalla.index', 'Pantalla de turnos', 'Para la TV del pasillo: números y consultorios, sin nombres.'],
        ['pantalla', Turno::class, 'citas.encuesta.index', 'Encuesta de satisfacción', 'Para una tablet en la sala de espera: un toque, anónima.'],
        ['citas.metricas', null, 'citas.metricas.index', 'Indicadores', 'Espera, fichas, inasistencias y satisfacción, con descarga para Excel.'],
        ['viewAny', Cupo::class, 'citas.agenda.index', 'Agenda del día', 'Cupos de cada profesional por canal y estado.'],
        ['viewAny', Horario::class, 'citas.horarios.index', 'Horarios de atención', 'Días, horas y cupos de cada profesional.'],
        ['viewAny', Bloqueo::class, 'citas.bloqueos.index', 'Ausencias del personal', 'Vacaciones, capacitaciones y licencias.'],
        ['viewAny', Feriado::class, 'citas.feriados.index', 'Feriados', 'Nacionales y departamentales.'],
    ];

    /** @return list<array{0: string, 1: ?class-string, 2: string, 3: string, 4: string}> */
    public static function para(User $user): array
    {
        return array_values(array_filter(self::TARJETAS, fn (array $t) => Gate::forUser($user)->allows($t[0], $t[1] ? [$t[1]] : [])));
    }
}
