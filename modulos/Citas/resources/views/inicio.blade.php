@use('Modulos\Citas\Models\Bloqueo')
@use('Modulos\Citas\Models\Cita')
@use('Modulos\Citas\Models\Cupo')
@use('Modulos\Citas\Models\Feriado')
@use('Modulos\Citas\Models\Horario')
@use('Modulos\Citas\Models\Turno')
@php
    $tarjetas = [
        ['ventanilla', Turno::class, 'citas.ventanilla.index', 'Ventanilla', 'Buscar al paciente y darle su ficha con número de turno.'],
        ['validarQr', Cita::class, 'citas.qr.index', 'Validar cita con QR', 'Lector USB, cámara o código corto. Funciona sin internet.'],
        ['viewAny', Cita::class, 'citas.reservas.index', 'Citas reservadas', 'Reservas para otro día con comprobante y QR.'],
        ['consultorio', Turno::class, 'citas.consultorio.index', 'Consultorio', 'Llamar, atender y cerrar los turnos de la cola.'],
        ['pantalla', Turno::class, 'citas.pantalla.index', 'Pantalla de turnos', 'Para la TV del pasillo: números y consultorios, sin nombres.'],
        ['pantalla', Turno::class, 'citas.encuesta.index', 'Encuesta de satisfacción', 'Para una tablet en la sala de espera: un toque, anónima.'],
        ['citas.metricas', null, 'citas.metricas.index', 'Indicadores', 'Espera, fichas, inasistencias y satisfacción, con descarga para Excel.'],
        ['viewAny', Cupo::class, 'citas.agenda.index', 'Agenda del día', 'Cupos de cada profesional por canal y estado.'],
        ['viewAny', Horario::class, 'citas.horarios.index', 'Horarios de atención', 'Días, horas y cupos de cada profesional.'],
        ['viewAny', Bloqueo::class, 'citas.bloqueos.index', 'Ausencias del personal', 'Vacaciones, capacitaciones y licencias.'],
        ['viewAny', Feriado::class, 'citas.feriados.index', 'Feriados', 'Nacionales y departamentales.'],
    ];
@endphp
<x-layouts.app titulo="Citas">
    <x-encabezado titulo="Módulo Citas" subtitulo="Agenda, cupos por canal, ventanilla, cola de turnos y validación por QR." />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($tarjetas as [$permiso, $modelo, $ruta, $titulo, $descripcion])
            @can($permiso, $modelo)
                <a href="{{ route($ruta) }}" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-500">
                    <h3 class="font-semibold text-slate-800">{{ $titulo }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $descripcion }}</p>
                </a>
            @endcan
        @endforeach
    </div>
</x-layouts.app>
