@php use App\Models\Notificacion; @endphp
<x-layouts.app titulo="Avisos">
    <x-encabezado titulo="Avisos por SMS o WhatsApp"
                  subtitulo="Avisos a los pacientes que aceptaron recibirlos. Salen de {{ $horario[0] }} a {{ $horario[1] }}; sin conexión, esperan y se reintentan solos. Aquí no se ven números ni textos." />

    @if ($canales->isEmpty())
        <div class="mb-6 rounded-md border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            Esta instalación no envía avisos: no hay canales activos en <code>SALUD_NOTIFICACIONES</code>. El sistema funciona igual; el paciente ve su ficha en pantalla y en el comprobante.
        </div>
    @endif
    @foreach ($desconocidos as $nombre)
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            El canal «{{ $nombre }}» de <code>SALUD_NOTIFICACIONES</code> no existe (los que hay: sms, whatsapp, simulado).
        </div>
    @endforeach

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($canales as $nombre => $falta)
            <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
                <p class="text-xs text-slate-500">Canal</p>
                <p class="text-lg font-semibold text-slate-800">{{ $nombre }}</p>
                <p class="text-xs {{ $falta ? 'text-red-700' : ($nombre === 'simulado' ? 'text-amber-700' : 'text-emerald-700') }}">
                    {{ $falta ? "Falta {$falta}" : ($nombre === 'simulado' ? 'No envía (capacitación)' : 'Listo') }}
                </p>
            </div>
        @endforeach
        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
            <p class="text-xs text-slate-500">Por enviar</p>
            <p class="text-xl font-semibold text-slate-800">{{ $pendientes }}</p>
        </div>
    </div>

    <h2 class="mb-2 mt-8 font-semibold text-slate-800">Últimos 30 días</h2>
    <x-tabla :columnas="['Aviso', ...array_values(Notificacion::ESTADOS)]">
        @forelse ($porTipo as $tipo => $estados)
            <tr>
                <td class="px-4 py-2">{{ $notificador->etiqueta($tipo) }}</td>
                @foreach (array_keys(Notificacion::ESTADOS) as $estado)
                    <td class="px-4 py-2 tabular-nums">{{ $estados[$estado] ?? 0 }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Sin avisos en los últimos 30 días.</td></tr>
        @endforelse
    </x-tabla>

    @if ($ultimos->isNotEmpty())
        <h2 class="mb-2 mt-8 font-semibold text-slate-800">Últimos avisos</h2>
        <x-tabla :columnas="['Creado', 'Aviso', 'Estado', 'Canal', 'Intentos', 'Error', 'Próximo intento']">
            @foreach ($ultimos as $n)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $n->created_at->format('d/m H:i') }}</td>
                    <td class="px-4 py-2">{{ $notificador->etiqueta($n->tipo) }}</td>
                    <td class="px-4 py-2">{{ Notificacion::ESTADOS[$n->estado] ?? $n->estado }}</td>
                    <td class="px-4 py-2">{{ $n->canal ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $n->intentos }}</td>
                    <td class="px-4 py-2 font-mono text-xs">{{ $n->error ?? '' }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $n->estado === Notificacion::PENDIENTE ? $n->enviar_desde->format('d/m H:i') : '' }}</td>
                </tr>
            @endforeach
        </x-tabla>
    @endif
</x-layouts.app>
