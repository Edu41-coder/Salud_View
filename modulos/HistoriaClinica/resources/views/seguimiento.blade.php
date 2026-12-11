@use('Modulos\HistoriaClinica\Services\Seguimiento')
<x-layouts.app titulo="Seguimiento materno-infantil">
    <x-encabezado titulo="Seguimiento materno-infantil"
                  subtitulo="Controles cuya fecha ya pasó, puérperas sin control y suplementos que tocan: para buscar a quien no volvió." />

    <nav class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('historia.seguimiento') }}" class="rounded-full px-3 py-1 {{ $tipo ? 'bg-slate-100 text-slate-700' : 'bg-teal-700 text-white' }}">Todos ({{ array_sum($conteo) }})</a>
        @foreach (Seguimiento::ETIQUETAS as $clave => $texto)
            <a href="{{ route('historia.seguimiento', ['tipo' => $clave]) }}" class="rounded-full px-3 py-1 {{ $tipo === $clave ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $texto }} ({{ $conteo[$clave] ?? 0 }})</a>
        @endforeach
    </nav>

    <x-tabla :columnas="['Desde', 'Pendiente', 'Paciente', 'Celular', '']">
        @forelse ($filas as $fila)
            <tr>
                <td class="px-4 py-2 whitespace-nowrap {{ $fila['desde']->lt(today()->subDays(14)) ? 'font-semibold text-red-700' : 'text-slate-600' }}">{{ $fila['desde']->format('d/m/Y') }}</td>
                <td class="px-4 py-2">{{ Seguimiento::ETIQUETAS[$fila['tipo']] }}<span class="block text-xs text-slate-500">{{ $fila['detalle'] }}</span></td>
                <td class="px-4 py-2">{{ $fila['paciente']->nombre_completo }}<span class="block text-xs text-slate-500">{{ $fila['paciente']->documento }} · {{ $fila['paciente']->edad }} años</span></td>
                <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $fila['paciente']->celular ?? '—' }}</td>
                <td class="px-4 py-2 text-right"><a href="{{ $fila['url'] }}" class="font-medium text-teal-700 hover:underline">Abrir</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Nadie pendiente.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
