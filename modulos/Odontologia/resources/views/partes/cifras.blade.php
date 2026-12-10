{{-- Cifras de odontología (de un centro o sumadas). Variable: $datos. --}}
@php
    use App\Enums\GrupoEtario;
    use Modulos\Odontologia\Enums\Procedimiento;
    use Modulos\Odontologia\Http\Controllers\ReporteController as R;
    $tarjeta = 'rounded-lg border border-slate-200 bg-white p-5 shadow-sm';
@endphp
<div class="mb-6 grid gap-4 sm:grid-cols-4">
    <div class="{{ $tarjeta }}"><p class="text-sm text-slate-500">Atenciones nuevas</p><p class="mt-1 text-3xl font-semibold text-slate-800">{{ $datos['atenciones']['nuevas'] ?? 0 }}</p></div>
    <div class="{{ $tarjeta }}"><p class="text-sm text-slate-500">Atenciones repetidas</p><p class="mt-1 text-3xl font-semibold text-slate-800">{{ $datos['atenciones']['repetidas'] ?? 0 }}</p></div>
    <div class="{{ $tarjeta }}"><p class="text-sm text-slate-500">CPO-D promedio</p><p class="mt-1 text-3xl font-semibold text-slate-800">{{ number_format(R::promedio($datos['cpod'] ?? []) ?? 0, 1, ',', '') }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $datos['cpod']['personas'] ?? 0 }} personas de 6 años o más</p></div>
    <div class="{{ $tarjeta }}"><p class="text-sm text-slate-500">ceo-d promedio</p><p class="mt-1 text-3xl font-semibold text-slate-800">{{ number_format(R::promedio($datos['ceod'] ?? []) ?? 0, 1, ',', '') }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $datos['ceod']['personas'] ?? 0 }} menores de 12 años</p></div>
</div>
<div class="grid gap-6 lg:grid-cols-2">
    <x-tabla :columnas="['Grupo de edad', 'Nuevas', 'Repetidas']">
        @foreach (GrupoEtario::cases() as $g)
            @php($f = $datos['por_edad'][$g->value] ?? [])
            <tr class="{{ $f ? '' : 'text-slate-400' }}"><td class="px-4 py-2">{{ $g->etiqueta() }}</td><td class="px-4 py-2 tabular-nums">{{ $f['nuevas'] ?? 0 }}</td><td class="px-4 py-2 tabular-nums">{{ $f['repetidas'] ?? 0 }}</td></tr>
        @endforeach
    </x-tabla>
    <x-tabla :columnas="['Procedimiento', 'Cantidad']">
        @foreach (Procedimiento::cases() as $p)
            <tr class="{{ ($datos['procedimientos'][$p->value] ?? 0) ? '' : 'text-slate-400' }}"><td class="px-4 py-2">{{ $p->etiqueta() }}</td><td class="px-4 py-2 tabular-nums">{{ $datos['procedimientos'][$p->value] ?? 0 }}</td></tr>
        @endforeach
    </x-tabla>
</div>
