<h2 class="mb-2 mt-8 font-semibold text-slate-800">Últimas sincronizaciones</h2>
<x-tabla :columnas="['Inicio', 'Centro', 'Tipo', 'Resultado', 'Enviados', 'Recibidos', 'Conflictos', 'Errores', 'Detalle']">
    @forelse ($historial as $log)
        <tr>
            <td class="px-4 py-2 text-slate-600">{{ \Carbon\Carbon::parse($log->inicio)->format('d/m H:i:s') }}</td>
            <td class="px-4 py-2">{{ $log->centro ?? '—' }}</td>
            <td class="px-4 py-2">{{ ucfirst($log->tipo) }}</td>
            <td class="px-4 py-2">
                <span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-100 text-emerald-800' => $log->exito, 'bg-red-100 text-red-800' => ! $log->exito])>
                    {{ $log->exito ? 'Correcta' : 'Incompleta' }}
                </span>
            </td>
            <td class="px-4 py-2">{{ $log->enviados }}</td>
            <td class="px-4 py-2">{{ $log->recibidos }}</td>
            <td class="px-4 py-2">{{ $log->conflictos }}</td>
            <td class="px-4 py-2">{{ $log->errores }}</td>
            <td class="px-4 py-2 text-xs text-slate-600">{{ $log->mensaje }}</td>
        </tr>
    @empty
        <tr><td colspan="9" class="px-4 py-6 text-center text-slate-500">Todavía no hubo ninguna sincronización.</td></tr>
    @endforelse
</x-tabla>
