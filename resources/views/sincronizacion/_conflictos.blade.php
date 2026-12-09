<h2 class="mb-2 mt-8 font-semibold text-slate-800">Conflictos por revisar</h2>
<p class="mb-2 text-sm text-slate-600">
    Registros que cambiaron a la vez aquí y en el otro lado. Ganó la versión del dueño del registro (quien lo creó).
    Revisa el registro y corrígelo si hace falta; después márcalo como revisado.
</p>
<x-tabla :columnas="['Fecha', 'Tabla', 'Registro', 'Motivo', 'Campos distintos', 'Ganó', '']">
    @forelse ($conflictos as $conflicto)
        <tr>
            <td class="px-4 py-2 text-slate-600">{{ \Carbon\Carbon::parse($conflicto->created_at)->format('d/m H:i') }}</td>
            <td class="px-4 py-2 font-mono text-xs">{{ $conflicto->entidad }}</td>
            <td class="px-4 py-2 font-mono text-xs">{{ $conflicto->entidad_id }}</td>
            <td class="px-4 py-2">{{ $conflicto->motivo === 'duplicado' ? 'Duplicado' : 'Cambio simultáneo' }}</td>
            <td class="px-4 py-2 text-xs">{{ implode(', ', json_decode($conflicto->campos ?? '[]', true) ?: ['—']) }}</td>
            <td class="px-4 py-2">{{ $conflicto->ganador ?? '—' }}</td>
            <td class="px-4 py-2 text-right">
                <form method="POST" action="{{ route('sincronizacion.revisar', $conflicto->id) }}">
                    @csrf
                    <button class="text-teal-700 hover:underline">Revisado</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No hay conflictos pendientes.</td></tr>
    @endforelse
</x-tabla>
