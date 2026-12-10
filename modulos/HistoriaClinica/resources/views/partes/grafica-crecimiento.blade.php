{{--
    Gráfica de crecimiento: curvas −3, −2, 0, +2 y +3 DE de la OMS (si se importaron) y las
    mediciones del niño. Variables: $grafica (titulo, unidad, curvas, puntos), $meses.
--}}
@php
    [$ancho, $alto, $izq, $der, $arr, $abj] = [640, 280, 44, 12, 10, 30];
    $valores = array_merge(array_merge(...array_map(fn ($c) => $c[1], $grafica['curvas']) ?: [[]]), array_column($grafica['puntos'], 1));
    $hayDatos = $valores !== [];
    $min = $hayDatos ? floor(min($valores) * 0.95) : 0;
    $max = $hayDatos ? ceil(max($valores) * 1.03) : 1;
    $x = fn (float $mes) => round($izq + ($ancho - $izq - $der) * min($mes, $meses) / $meses, 1);
    $y = fn (float $v) => round($alto - $abj - ($alto - $arr - $abj) * ($v - $min) / max(1, $max - $min), 1);
    $paso = $meses <= 24 ? 3 : 6;
    $pasoY = max(1, (int) ceil(($max - $min) / 6));
    $estilos = [['#dc2626', '4 3'], ['#d97706', '4 3'], ['#059669', ''], ['#d97706', '4 3'], ['#dc2626', '4 3']];
@endphp
<figure class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
    <figcaption class="mb-2 font-semibold text-slate-800">{{ $grafica['titulo'] }} <span class="font-normal text-slate-500">({{ $grafica['unidad'] }} · meses)</span></figcaption>
    @if (! $hayDatos)
        <p class="py-8 text-center text-sm text-slate-500">Sin mediciones todavía.</p>
    @else
        <svg viewBox="0 0 {{ $ancho }} {{ $alto }}" class="w-full" role="img" aria-label="{{ $grafica['titulo'] }}">
            @for ($v = (int) $min; $v <= $max; $v += $pasoY)
                <line x1="{{ $izq }}" x2="{{ $ancho - $der }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" stroke="#e2e8f0" />
                <text x="{{ $izq - 6 }}" y="{{ $y($v) + 4 }}" text-anchor="end" font-size="11" fill="#64748b">{{ $v }}</text>
            @endfor
            @for ($m = 0; $m <= $meses; $m += $paso)
                <line x1="{{ $x($m) }}" x2="{{ $x($m) }}" y1="{{ $arr }}" y2="{{ $alto - $abj }}" stroke="#f1f5f9" />
                <text x="{{ $x($m) }}" y="{{ $alto - $abj + 16 }}" text-anchor="middle" font-size="11" fill="#64748b">{{ $m }}</text>
            @endfor

            @foreach ($estilos as $i => [$color, $trazo])
                @if ($grafica['curvas'] !== [])
                    <polyline fill="none" stroke="{{ $color }}" stroke-width="1.5" @if ($trazo) stroke-dasharray="{{ $trazo }}" @endif
                              points="{{ collect($grafica['curvas'])->map(fn ($c) => $x($c[0]).','.$y($c[1][$i]))->implode(' ') }}" />
                @endif
            @endforeach

            @if (count($grafica['puntos']) > 1)
                <polyline fill="none" stroke="#0f766e" stroke-width="2"
                          points="{{ collect($grafica['puntos'])->map(fn ($p) => $x($p[0]).','.$y($p[1]))->implode(' ') }}" />
            @endif
            @foreach ($grafica['puntos'] as [$mes, $valor])
                <circle cx="{{ $x($mes) }}" cy="{{ $y($valor) }}" r="4" fill="#0f766e"><title>{{ $mes }} meses: {{ $valor }} {{ $grafica['unidad'] }}</title></circle>
            @endforeach
        </svg>
        @if ($grafica['curvas'] !== [])
            <p class="mt-1 text-xs text-slate-500">Curvas OMS: <span class="text-emerald-700">mediana</span> · <span class="text-amber-700">±2 DE</span> · <span class="text-red-700">±3 DE</span></p>
        @endif
    @endif
</figure>
