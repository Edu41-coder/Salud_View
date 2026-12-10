{{-- Cifras de referencias (de un centro o sumadas). Variable: $datos. --}}
@php
    use Modulos\Referencias\Enums\Prioridad;
    $e = $datos['enviadas'] ?? [];
    $r = $datos['recibidas'] ?? [];
    $tarjeta = 'rounded-lg border border-slate-200 bg-white p-5 shadow-sm';
    $porcentaje = fn ($parte, $total) => $total ? round(100 * $parte / $total).' %' : '—';
@endphp
<div class="mb-6 grid gap-4 sm:grid-cols-4">
    <div class="{{ $tarjeta }}"><p class="text-sm text-slate-500">Referencias enviadas</p><p class="mt-1 text-3xl font-semibold text-slate-800">{{ $e['total'] ?? 0 }}</p></div>
    <div class="{{ $tarjeta }}"><p class="text-sm text-slate-500">Con contrarreferencia</p><p class="mt-1 text-3xl font-semibold text-slate-800">{{ $e['respondidas'] ?? 0 }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $porcentaje($e['respondidas'] ?? 0, $e['total'] ?? 0) }} de las enviadas</p></div>
    <div class="{{ $tarjeta }}"><p class="text-sm text-slate-500">Referencias recibidas</p><p class="mt-1 text-3xl font-semibold text-slate-800">{{ $r['total'] ?? 0 }}</p></div>
    <div class="{{ $tarjeta }}"><p class="text-sm text-slate-500">Recibidas sin llegada del paciente</p><p class="mt-1 text-3xl font-semibold text-slate-800">{{ $r['sin_llegar'] ?? 0 }}</p></div>
</div>
<div class="grid gap-6 lg:grid-cols-2">
    <x-tabla :columnas="['Prioridad', 'Enviadas']">
        @foreach (Prioridad::cases() as $p)
            <tr><td class="px-4 py-2">{{ $p->etiqueta() }}</td><td class="px-4 py-2 tabular-nums">{{ $e['por_prioridad'][$p->value] ?? 0 }}</td></tr>
        @endforeach
    </x-tabla>
    <x-tabla :columnas="['Destino', 'Enviadas']">
        @forelse (collect($e['por_destino'] ?? [])->sortDesc() as $destino => $n)
            <tr><td class="px-4 py-2">{{ $destino }}</td><td class="px-4 py-2 tabular-nums">{{ $n }}</td></tr>
        @empty
            <tr><td colspan="2" class="px-4 py-3 text-slate-500">Sin referencias en el periodo.</td></tr>
        @endforelse
    </x-tabla>
</div>
