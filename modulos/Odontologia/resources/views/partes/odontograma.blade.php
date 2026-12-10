{{--
    Odontograma (numeración FDI). Variables: $marcas (list de {pieza, cara, hallazgo}),
    $editable (bool). Si es editable, envía las marcas como JSON en el campo «hallazgos».

    Caras: O (oclusal, centro), V (vestibular), L (lingual o palatino), M (mesial), D (distal).
    Arriba de cada pieza va la cara vestibular en los superiores y la lingual en los inferiores;
    la mesial mira hacia la línea media.
--}}
@php
    use Modulos\Odontologia\Enums\Hallazgo;
    use Modulos\Odontologia\Services\Odontograma;
    $colores = collect(Hallazgo::cases())->mapWithKeys(fn ($h) => [$h->value => $h->color()])->all();
    $deCara = collect(Hallazgo::cases())->filter->deCara()->map->value->values()->all();
    $caras = function (int $pieza): array {
        $cuadrante = intdiv($pieza, 10);
        $superior = in_array($cuadrante, [1, 2, 5, 6], true);
        $derechaDelPaciente = in_array($cuadrante, [1, 4, 5, 8], true);

        return [
            'arriba' => $superior ? 'V' : 'L', 'abajo' => $superior ? 'L' : 'V',
            'izquierda' => $derechaDelPaciente ? 'D' : 'M', 'derecha' => $derechaDelPaciente ? 'M' : 'D',
        ];
    };
    $t = 34; // tamaño de la pieza
@endphp
<div x-data="{
        marcas: @js(array_values($marcas)),
        herramienta: 'caries',
        editable: @js($editable),
        colores: @js($colores),
        deCara: @js($deCara),
        marca(p, c) { return this.marcas.find(m => m.pieza === p && m.cara === c) },
        color(p, c) { const m = this.marca(p, c); return m ? this.colores[m.hallazgo] : '#ffffff' },
        entera(p) { return this.marca(p, null)?.hallazgo ?? '' },
        marcar(p, c) {
            if (! this.editable) return;
            const h = this.herramienta;
            if (h === 'borrar') { this.marcas = this.marcas.filter(m => m.pieza !== p); return; }
            const cara = this.deCara.includes(h) ? c : null;
            const actual = this.marca(p, cara);
            this.marcas = this.marcas.filter(m => ! (m.pieza === p && m.cara === cara));
            if (! actual || actual.hallazgo !== h) this.marcas.push({ pieza: p, cara: cara, hallazgo: h });
        },
     }" class="space-y-3">
    @if ($editable)
        <input type="hidden" name="hallazgos" :value="JSON.stringify(marcas)">
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <span class="text-slate-600">Marcar:</span>
            @foreach (Hallazgo::cases() as $h)
                <button type="button" @click="herramienta = '{{ $h->value }}'"
                        :class="herramienta === '{{ $h->value }}' ? 'ring-2 ring-teal-500' : ''"
                        class="inline-flex items-center gap-1 rounded border border-slate-300 bg-white px-2 py-1">
                    <span class="inline-block h-3 w-3 rounded-sm" style="background: {{ $h->color() }}"></span>{{ $h->etiqueta() }}{{ $h->deCara() ? '' : ' (pieza)' }}
                </button>
            @endforeach
            <button type="button" @click="herramienta = 'borrar'" :class="herramienta === 'borrar' ? 'ring-2 ring-teal-500' : ''"
                    class="rounded border border-slate-300 bg-white px-2 py-1">Borrar pieza</button>
        </div>
        <p class="text-xs text-slate-500">Caries, obturado y sellante se marcan en una cara; lo demás, en toda la pieza. Tocar otra vez lo mismo lo quita.</p>
    @endif

    <div class="overflow-x-auto">
        @foreach (Odontograma::FILAS as $fila => $piezas)
            @php($ancho = count($piezas) * ($t + 6))
            <svg viewBox="0 0 {{ $ancho }} {{ $t + 16 }}" width="{{ $ancho }}" class="{{ str_contains($fila, 'temporal') ? 'mx-auto' : '' }} block" role="img" aria-label="Piezas {{ $piezas[0] }} a {{ end($piezas) }}">
                @foreach ($piezas as $i => $pieza)
                    @php([$x, $c] = [$i * ($t + 6) + 3, $caras($pieza)])
                    @php($y = str_starts_with($fila, 'superior') ? 14 : 2)
                    <text x="{{ $x + $t / 2 }}" y="{{ str_starts_with($fila, 'superior') ? 10 : $t + 14 }}" text-anchor="middle" font-size="10" fill="#475569">{{ $pieza }}</text>
                    <g transform="translate({{ $x }} {{ $y }})" stroke="#64748b" stroke-width="1" class="{{ $editable ? 'cursor-pointer' : '' }}">
                        <polygon points="0,0 {{ $t }},0 {{ $t * 2 / 3 }},{{ $t / 3 }} {{ $t / 3 }},{{ $t / 3 }}" :fill="color({{ $pieza }}, '{{ $c['arriba'] }}')" @click="marcar({{ $pieza }}, '{{ $c['arriba'] }}')"><title>{{ $pieza }} {{ $c['arriba'] }}</title></polygon>
                        <polygon points="0,{{ $t }} {{ $t }},{{ $t }} {{ $t * 2 / 3 }},{{ $t * 2 / 3 }} {{ $t / 3 }},{{ $t * 2 / 3 }}" :fill="color({{ $pieza }}, '{{ $c['abajo'] }}')" @click="marcar({{ $pieza }}, '{{ $c['abajo'] }}')"><title>{{ $pieza }} {{ $c['abajo'] }}</title></polygon>
                        <polygon points="0,0 {{ $t / 3 }},{{ $t / 3 }} {{ $t / 3 }},{{ $t * 2 / 3 }} 0,{{ $t }}" :fill="color({{ $pieza }}, '{{ $c['izquierda'] }}')" @click="marcar({{ $pieza }}, '{{ $c['izquierda'] }}')"><title>{{ $pieza }} {{ $c['izquierda'] }}</title></polygon>
                        <polygon points="{{ $t }},0 {{ $t }},{{ $t }} {{ $t * 2 / 3 }},{{ $t * 2 / 3 }} {{ $t * 2 / 3 }},{{ $t / 3 }}" :fill="color({{ $pieza }}, '{{ $c['derecha'] }}')" @click="marcar({{ $pieza }}, '{{ $c['derecha'] }}')"><title>{{ $pieza }} {{ $c['derecha'] }}</title></polygon>
                        <rect x="{{ $t / 3 }}" y="{{ $t / 3 }}" width="{{ $t / 3 }}" height="{{ $t / 3 }}" :fill="color({{ $pieza }}, 'O')" @click="marcar({{ $pieza }}, 'O')"><title>{{ $pieza }} O</title></rect>
                        {{-- Hallazgos de toda la pieza, encima. --}}
                        <g pointer-events="none" stroke-width="3" fill="none">
                            <g x-show="['ausente', 'extraccion'].includes(entera({{ $pieza }}))" :stroke="entera({{ $pieza }}) === 'ausente' ? '{{ Hallazgo::Ausente->color() }}' : '{{ Hallazgo::ExtraccionIndicada->color() }}'">
                                <line x1="2" y1="2" x2="{{ $t - 2 }}" y2="{{ $t - 2 }}" /><line x1="{{ $t - 2 }}" y1="2" x2="2" y2="{{ $t - 2 }}" />
                            </g>
                            <circle x-show="entera({{ $pieza }}) === 'corona'" cx="{{ $t / 2 }}" cy="{{ $t / 2 }}" r="{{ $t / 2 - 2 }}" stroke="{{ Hallazgo::Corona->color() }}" />
                            <line x-show="entera({{ $pieza }}) === 'endodoncia'" x1="{{ $t / 2 }}" y1="1" x2="{{ $t / 2 }}" y2="{{ $t - 1 }}" stroke="{{ Hallazgo::Endodoncia->color() }}" />
                            <polyline x-show="entera({{ $pieza }}) === 'fractura'" points="4,6 {{ $t / 2 }},{{ $t / 2 - 4 }} {{ $t / 2 - 4 }},{{ $t / 2 + 4 }} {{ $t - 4 }},{{ $t - 6 }}" stroke="{{ Hallazgo::Fractura->color() }}" />
                        </g>
                    </g>
                @endforeach
            </svg>
        @endforeach
    </div>
</div>
