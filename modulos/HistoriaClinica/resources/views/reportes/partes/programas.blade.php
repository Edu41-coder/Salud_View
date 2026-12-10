{{-- Cifras de control prenatal y crecimiento. Variable: $datos (cifras de ReportesClinicos::programas o su suma). --}}
@php
    use App\Enums\GrupoEtario;
    use Modulos\HistoriaClinica\Http\Controllers\ReporteController as R;
    $p = $datos['prenatal'] ?? [];
    $c = $datos['crecimiento'] ?? [];
@endphp
<h2 class="mb-2 font-semibold text-slate-800">Control prenatal</h2>
<div class="mb-4 grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
    @foreach (R::ETIQUETAS_PRENATAL as $clave => $texto)
        @include('historia::reportes.partes.tarjeta', ['titulo' => $texto, 'valor' => $p[$clave] ?? 0])
    @endforeach
</div>
<div class="mb-8 max-w-md">
    <x-tabla :columnas="['Edad de la madre (primer control)', 'Cantidad']">
        @php($porEdad = $p['nuevas_por_edad'] ?? [])
        @forelse (array_filter(GrupoEtario::cases(), fn ($g) => ($porEdad[$g->value] ?? 0) > 0) as $grupo)
            <tr><td class="px-4 py-2">{{ $grupo->etiqueta() }}</td><td class="px-4 py-2 tabular-nums">{{ $porEdad[$grupo->value] }}</td></tr>
        @empty
            <tr><td colspan="2" class="px-4 py-3 text-slate-500">Sin primeros controles en el periodo.</td></tr>
        @endforelse
    </x-tabla>
</div>

<h2 class="mb-2 font-semibold text-slate-800">Crecimiento del menor de 5 años ({{ $c['controles'] ?? 0 }} controles)</h2>
<div class="grid gap-6 lg:grid-cols-2">
    <x-tabla :columnas="['Grupo de edad', 'Nuevos', 'Repetidos', 'Total']">
        @foreach (R::GRUPOS_CRECIMIENTO as $clave => $texto)
            @php([$n, $r] = [$c['por_edad'][$clave]['nuevos'] ?? 0, $c['por_edad'][$clave]['repetidos'] ?? 0])
            <tr>
                <td class="px-4 py-2">{{ $texto }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $n }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $r }}</td>
                <td class="px-4 py-2 font-medium tabular-nums">{{ $n + $r }}</td>
            </tr>
        @endforeach
    </x-tabla>
    <x-tabla :columnas="['Estado nutricional', 'Controles']">
        @foreach (R::ETIQUETAS_NUTRICION as $clave => $texto)
            @continue($clave === 'sin_referencia' && empty($c['peso_talla'][$clave]))
            <tr><td class="px-4 py-2">{{ $texto }}</td><td class="px-4 py-2 tabular-nums">{{ $c['peso_talla'][$clave] ?? 0 }}</td></tr>
        @endforeach
        <tr><td class="px-4 py-2">Talla baja (talla para la edad &lt; −2 DE)</td><td class="px-4 py-2 tabular-nums">{{ $c['talla_baja'] ?? 0 }}</td></tr>
        <tr><td class="px-4 py-2">Bajo peso (peso para la edad &lt; −2 DE)</td><td class="px-4 py-2 tabular-nums">{{ $c['bajo_peso'] ?? 0 }}</td></tr>
    </x-tabla>
</div>
