<x-layouts.app titulo="Historia clínica">
    <x-encabezado titulo="Historia clínica" :subtitulo="$personal->nombre_completo.' · busca al paciente para ver su historia o registrar '.($esMedico ? 'una consulta' : 'la preconsulta o un control')" />

    <form method="GET" action="{{ route('historia.inicio') }}" class="mb-8 flex max-w-2xl gap-2">
        <input type="search" name="q" value="{{ $busqueda }}" autofocus placeholder="CI, código temporal o nombre y apellidos"
               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
        <x-boton>Buscar</x-boton>
    </form>

    @if ($busqueda !== '')
        <section class="mb-8">
            <h2 class="mb-2 font-semibold text-slate-800">Pacientes encontrados</h2>
            <x-tabla :columnas="['Paciente', 'Documento', 'Edad', '']">
                @forelse ($pacientes as $paciente)
                    <tr>
                        <td class="px-4 py-2">{{ $paciente->nombre_completo }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $paciente->documento }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $paciente->edad }} años</td>
                        <td class="px-4 py-2 text-right">
                            <a href="{{ route('historia.preconsultas.create', $paciente) }}" class="mr-4 font-medium text-teal-700 hover:underline">Preconsulta</a>
                            <a href="{{ route('historia.enfermeria.create', $paciente) }}" class="mr-4 font-medium text-teal-700 hover:underline">Atención de enfermería</a>
                            <a href="{{ route('historia.paciente', $paciente) }}" class="font-medium text-teal-700 hover:underline">Ver historia</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Ningún paciente coincide. Si es nuevo, lo registra la ventanilla.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    @endif

    <p class="-mt-4 mb-8 text-sm"><a href="{{ route('historia.seguimiento') }}" class="font-medium text-teal-700 hover:underline">Seguimiento materno-infantil →</a>
        <span class="text-slate-500">controles atrasados y suplementos que tocan</span></p>

    <section class="mb-8">
        <h2 class="mb-2 font-semibold text-slate-800">Preconsultas de hoy ({{ $preconsultasHoy->count() }})</h2>
        <x-tabla :columnas="['Hora', 'Paciente', 'PA', 'Temp.', 'Peso', 'Estado']">
            @forelse ($preconsultasHoy as $pre)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $pre->tomada_en->format('H:i') }}</td>
                    <td class="px-4 py-2"><a href="{{ route('historia.paciente', $pre->paciente) }}" class="text-teal-700 hover:underline">{{ $pre->paciente->nombre_completo }}</a></td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $pre->presion_sistolica ? "{$pre->presion_sistolica}/{$pre->presion_diastolica}" : '—' }}</td>
                    <td class="px-4 py-2">{{ $pre->temperatura !== null ? "{$pre->temperatura} °C" : '—' }}</td>
                    <td class="px-4 py-2">{{ $pre->peso !== null ? rtrim(rtrim((string) $pre->peso, '0'), '.').' kg' : '—' }}</td>
                    <td class="px-4 py-2">
                        @if ($pre->consulta_id)
                            <span class="rounded bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800">En consulta</span>
                        @else
                            <span class="rounded bg-sky-100 px-2 py-0.5 text-xs text-sky-800">Esperando al médico</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Hoy no se registraron preconsultas.</td></tr>
            @endforelse
        </x-tabla>
    </section>

    @if ($esMedico)
    <div class="grid gap-8 lg:grid-cols-2">
        <section>
            <h2 class="mb-2 font-semibold text-slate-800">Consultas sin cerrar ({{ $pendientes->count() }})</h2>
            <p class="mb-3 text-sm text-slate-600">Atenciones terminadas en el consultorio o consultas empezadas que todavía no cerraste.</p>
            <x-tabla :columnas="['Fecha', 'Paciente', '']">
                @forelse ($pendientes as $consulta)
                    <tr>
                        <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $consulta->atendida_en->format('d/m H:i') }}</td>
                        <td class="px-4 py-2">{{ $consulta->paciente->nombre_completo }}</td>
                        <td class="px-4 py-2 text-right">
                            <a href="{{ route('historia.consultas.edit', $consulta) }}" class="font-medium text-teal-700 hover:underline">Completar</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">Nada pendiente.</td></tr>
                @endforelse
            </x-tabla>
        </section>

        <section>
            <h2 class="mb-2 font-semibold text-slate-800">Mis últimas consultas cerradas</h2>
            <p class="mb-3 text-sm text-slate-600">&nbsp;</p>
            <x-tabla :columnas="['Fecha', 'Paciente', 'Diagnóstico']">
                @forelse ($recientes as $consulta)
                    <tr>
                        <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $consulta->atendida_en->format('d/m/Y') }}</td>
                        <td class="px-4 py-2"><a href="{{ route('historia.consultas.show', $consulta) }}" class="text-teal-700 hover:underline">{{ $consulta->paciente->nombre_completo }}</a></td>
                        <td class="px-4 py-2 font-mono text-xs text-slate-600">{{ $consulta->diagnosticos->firstWhere('principal', true)?->cie10_codigo }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">Todavía no cerraste ninguna consulta.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    </div>
    @endif
</x-layouts.app>
