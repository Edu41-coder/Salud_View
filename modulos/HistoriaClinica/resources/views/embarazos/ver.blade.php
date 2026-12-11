@php
    use Modulos\HistoriaClinica\Models\Embarazo;
    $numero = 'mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
    $paciente = $embarazo->paciente;
@endphp
<x-layouts.app :titulo="'Control prenatal · '.$paciente->nombre_completo">
    <x-encabezado :titulo="'Control prenatal · '.$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · '.$paciente->edad.' años'">
        <x-boton :href="route('historia.paciente', $paciente)" variante="secundario">Ver historia</x-boton>
    </x-encabezado>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <dl class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach (array_filter([
            'Edad gestacional hoy' => $edadHoy !== null ? Embarazo::semanas(max(0, $edadHoy)) : null,
            'FUM' => $embarazo->fum?->format('d/m/Y') ?? 'No se conoce',
            'Fecha probable de parto' => $embarazo->fpp->format('d/m/Y'),
            'Fórmula obstétrica' => "G{$embarazo->gestas} P{$embarazo->partos} C{$embarazo->cesareas} A{$embarazo->abortos}",
            'Riesgo' => $embarazo->riesgo->etiqueta(),
            'Peso previo · talla' => $embarazo->peso_previo || $embarazo->talla_madre
                ? trim(($embarazo->peso_previo ? rtrim(rtrim((string) $embarazo->peso_previo, '0'), '.').' kg' : '—').' · '.($embarazo->talla_madre ? rtrim(rtrim((string) $embarazo->talla_madre, '0'), '.').' cm' : '—')
                    .($embarazo->peso_previo && $embarazo->talla_madre ? ' · IMC '.number_format((float) $embarazo->peso_previo / (((float) $embarazo->talla_madre / 100) ** 2), 1, ',', '') : ''))
                : null,
            'Planeado' => $embarazo->planeado === null ? null : ($embarazo->planeado ? 'Sí' : 'No'),
            'Estado' => $embarazo->enCurso() ? null : $embarazo->desenlace?->etiqueta().' · '.$embarazo->terminado_en?->format('d/m/Y'),
        ]) as $nombre => $valor)
            <div class="rounded-md border border-slate-200 bg-white px-3 py-2 shadow-sm">
                <dt class="text-xs text-slate-500">{{ $nombre }}</dt>
                <dd class="font-medium {{ $nombre === 'Riesgo' && $embarazo->riesgo->value === 'alto' ? 'text-red-700' : 'text-slate-800' }}">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    @if (filled($embarazo->factores_riesgo))
        <p class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <span class="font-semibold">Factores de riesgo:</span> {{ $embarazo->factores_riesgo }}
        </p>
    @endif

    <section class="mb-8">
        <h2 class="mb-2 font-semibold text-slate-800">Controles ({{ $embarazo->controles->count() }})</h2>
        <x-tabla :columnas="['N.º', 'Fecha', 'EG', 'Peso', 'PA', 'AU', 'FCF', 'Presentación', 'Hierro', 'Próximo', 'Responsable']">
            @forelse ($embarazo->controles as $control)
                <tr>
                    <td class="px-4 py-2 font-medium">{{ $control->numero }}.º</td>
                    <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $control->fecha->format('d/m/Y') }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ Embarazo::semanas($control->edad_gestacional) }}</td>
                    <td class="px-4 py-2">{{ $control->peso !== null ? rtrim(rtrim((string) $control->peso, '0'), '.').' kg' : '—' }}</td>
                    <td class="px-4 py-2 whitespace-nowrap {{ $control->presion_sistolica >= 140 || $control->presion_diastolica >= 90 ? 'font-semibold text-red-700' : '' }}">
                        {{ $control->presion_sistolica ? "{$control->presion_sistolica}/{$control->presion_diastolica}" : '—' }}</td>
                    <td class="px-4 py-2">{{ $control->altura_uterina ? "{$control->altura_uterina} cm" : '—' }}</td>
                    <td class="px-4 py-2">{{ $control->fcf ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $control->presentacion?->etiqueta() ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $control->hierro ? 'Sí' : 'No' }}</td>
                    <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $control->proximo_control?->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $control->personal->nombre_completo }}</td>
                </tr>
                @if (filled($control->observaciones) || $control->edema)
                    <tr><td></td><td colspan="10" class="px-4 pb-2 text-sm text-slate-600">
                        @if ($control->edema)<span class="mr-2 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">Edema</span>@endif
                        {{ $control->observaciones }}</td></tr>
                @endif
            @empty
                <tr><td colspan="11" class="px-4 py-6 text-center text-slate-500">Todavía no hay controles.</td></tr>
            @endforelse
        </x-tabla>
    </section>

    <section class="mb-8">
        <h2 class="mb-2 font-semibold text-slate-800">Exámenes ({{ $embarazo->examenes->count() }})</h2>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <x-tabla :columnas="['Fecha', 'Examen', 'Resultado', 'Responsable']">
                    @forelse ($embarazo->examenes as $examen)
                        <tr>
                            <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $examen->fecha->format('d/m/Y') }}</td>
                            <td class="px-4 py-2">{{ $examen->tipo->etiqueta() }}</td>
                            <td class="px-4 py-2 {{ $examen->alterado ? 'font-semibold text-red-700' : '' }}">{{ $examen->resultado }}{{ $examen->alterado ? ' (alterado)' : '' }}</td>
                            <td class="px-4 py-2 text-slate-600">{{ $examen->personal->nombre_completo }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Sin exámenes registrados.</td></tr>
                    @endforelse
                </x-tabla>
            </div>
            @if ($embarazo->enCurso())
                <form method="POST" action="{{ route('historia.embarazos.examen', $embarazo) }}" class="space-y-3 self-start rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="font-semibold text-slate-800">Registrar examen</h3>
                    <x-seleccion nombre="tipo" etiqueta="Examen" :opciones="$examenes" vacio="Elige…" />
                    <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="today()->toDateString()" :max="today()->toDateString()" />
                    <x-campo nombre="resultado" etiqueta="Resultado" ayuda="P. ej. «O Rh+», «11,2 g/dl», «no reactivo». Se guarda cifrado." />
                    <x-casilla nombre="alterado" etiqueta="Resultado alterado (reactivo, anemia, glucemia alta…)" />
                    <x-boton variante="secundario">Registrar examen</x-boton>
                </form>
            @endif
        </div>
    </section>

    @if ($embarazo->parto)
        @php($parto = $embarazo->parto)
        <section class="mb-8 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-2 font-semibold text-slate-800">Parto</h2>
            <p class="text-sm text-slate-700">{{ $parto->tipo->etiqueta() }} · {{ $parto->fecha_hora->format('d/m/Y H:i') }} · {{ Embarazo::semanas((int) $parto->edad_gestacional) }}
                · {{ $parto->lugar->etiqueta() }} · atendido por: {{ strtolower($parto->atendido_por->etiqueta()) }}</p>
            @if ($parto->complicado || filled($parto->complicaciones))
                <p class="mt-1 text-sm text-red-700"><span class="font-semibold">Complicaciones:</span> {{ $parto->complicaciones ?? 'Sí' }}</p>
            @endif
            <div class="mt-3">
                <x-tabla :columnas="['', 'Sexo', 'Estado', 'Peso', 'Talla', 'PC', 'Apgar', 'Paciente']">
                    @foreach ($parto->recienNacidos as $rn)
                        <tr>
                            <td class="px-4 py-2">{{ $rn->orden }}</td>
                            <td class="px-4 py-2">{{ $rn->sexo->etiqueta() }}</td>
                            <td class="px-4 py-2">{{ $rn->vivo ? 'Nacido vivo' : 'Nacido muerto' }}</td>
                            <td class="px-4 py-2 {{ $rn->bajoPeso() ? 'font-semibold text-red-700' : '' }}">{{ $rn->peso_gramos ? $rn->peso_gramos.' g' : '—' }}</td>
                            <td class="px-4 py-2">{{ $rn->talla ? rtrim(rtrim((string) $rn->talla, '0'), '.').' cm' : '—' }}</td>
                            <td class="px-4 py-2">{{ $rn->perimetro_cefalico ? rtrim(rtrim((string) $rn->perimetro_cefalico, '0'), '.').' cm' : '—' }}</td>
                            <td class="px-4 py-2">{{ $rn->apgar_1 ?? '—' }} / {{ $rn->apgar_5 ?? '—' }}</td>
                            <td class="px-4 py-2">
                                @if ($rn->paciente)
                                    <a href="{{ route('historia.paciente', $rn->paciente) }}" class="text-teal-700 hover:underline">{{ $rn->paciente->nombre_completo }}</a>
                                    <span class="block text-xs text-slate-500">{{ $rn->paciente->documento }}</span>
                                @else — @endif
                            </td>
                        </tr>
                    @endforeach
                </x-tabla>
            </div>
        </section>
    @endif

    @if ($puedeParto)
        <form method="POST" action="{{ route('historia.embarazos.parto', $embarazo) }}" class="mb-8 space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
              x-data="{ gemelos: {{ old('recien_nacidos.1.sexo') ? 'true' : 'false' }} }">
            @csrf
            <h2 class="font-semibold text-slate-800">Registrar el parto</h2>
            <p class="text-sm text-slate-600">Cierra el embarazo. Cada recién nacido vivo queda registrado como paciente con código temporal (con los apellidos, el domicilio y el celular de la madre) y, si anotas su peso y su talla, con su primer control de crecimiento.</p>
            <div class="grid gap-4 sm:grid-cols-4">
                <x-campo nombre="fecha_hora" etiqueta="Fecha y hora" tipo="datetime-local" :max="now()->format('Y-m-d\TH:i')" />
                <x-seleccion nombre="tipo" etiqueta="Vía" :opciones="$tiposParto" valor="vaginal" />
                <x-seleccion nombre="lugar" etiqueta="Lugar" :opciones="$lugares" valor="este_centro" />
                <x-seleccion nombre="atendido_por" etiqueta="Atendido por" :opciones="$atendidoPor" vacio="Elige…" />
            </div>
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="pt-6"><x-casilla nombre="complicado" etiqueta="Hubo complicaciones" /></div>
                <div class="sm:col-span-3">
                    <label for="campo-complicaciones" class="block text-sm font-medium text-slate-700">Complicaciones</label>
                    <textarea id="campo-complicaciones" name="complicaciones" rows="2" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('complicaciones') }}</textarea>
                </div>
            </div>
            @foreach ([0, 1] as $i)
                <fieldset class="rounded-md border border-slate-200 p-3" @if ($i === 1) x-show="gemelos" x-cloak @endif>
                    <legend class="px-1 text-sm font-medium text-slate-700">Recién nacido {{ $i === 1 ? '2 (gemelar)' : '' }}</legend>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-7">
                        <div>
                            <label for="rn-{{ $i }}-sexo" class="block text-xs font-medium text-slate-600">Sexo</label>
                            <select id="rn-{{ $i }}-sexo" name="recien_nacidos[{{ $i }}][sexo]" class="{{ $numero }} bg-white">
                                <option value="">—</option>
                                @foreach (\App\Enums\Sexo::opciones() as $valor => $texto)
                                    <option value="{{ $valor }}" @selected(old("recien_nacidos.$i.sexo") === $valor)>{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="rn-{{ $i }}-vivo" class="block text-xs font-medium text-slate-600">Estado</label>
                            <select id="rn-{{ $i }}-vivo" name="recien_nacidos[{{ $i }}][vivo]" class="{{ $numero }} bg-white">
                                <option value="1" @selected(old("recien_nacidos.$i.vivo", '1') === '1')>Vivo</option>
                                <option value="0" @selected(old("recien_nacidos.$i.vivo") === '0')>Muerto</option>
                            </select>
                        </div>
                        @foreach ([['peso_gramos', 'Peso (g)', '1'], ['talla', 'Talla (cm)', '0.1'], ['perimetro_cefalico', 'PC (cm)', '0.1'], ['apgar_1', 'Apgar 1′', '1'], ['apgar_5', 'Apgar 5′', '1']] as [$campo, $texto, $paso])
                            <div>
                                <label for="rn-{{ $i }}-{{ $campo }}" class="block text-xs font-medium text-slate-600">{{ $texto }}</label>
                                <input id="rn-{{ $i }}-{{ $campo }}" name="recien_nacidos[{{ $i }}][{{ $campo }}]" type="number" step="{{ $paso }}" inputmode="decimal"
                                       value="{{ old("recien_nacidos.$i.$campo") }}" class="{{ $numero }}">
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <label class="inline-flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" x-model="gemelos" class="h-4 w-4 rounded border-slate-300 text-teal-600"> Parto gemelar</label>
            <div><x-boton onclick="return confirm('¿Registrar el parto? El embarazo se cerrará.')">Registrar parto</x-boton></div>
        </form>
    @endif

    @if ($embarazo->terminoEnParto())
        <section class="mb-8">
            <h2 class="mb-2 font-semibold text-slate-800">Puerperio ({{ $embarazo->controlesPuerperio->count() }} controles)</h2>
            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <x-tabla :columnas="['N.º', 'Fecha', 'Días', 'PA', 'Temp.', 'Útero', 'Loquios', 'Lactancia exclusiva', 'Método', 'Próximo']">
                        @forelse ($embarazo->controlesPuerperio as $p)
                            @php($sn = fn (?bool $v, string $si, string $no) => $v === null ? '—' : ($v ? $si : $no))
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $p->numero }}.º</td>
                                <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $p->fecha->format('d/m/Y') }}</td>
                                <td class="px-4 py-2">{{ $p->dias_posparto }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $p->presion_sistolica ? "{$p->presion_sistolica}/{$p->presion_diastolica}" : '—' }}</td>
                                <td class="px-4 py-2">{{ $p->temperatura !== null ? "{$p->temperatura} °C" : '—' }}</td>
                                <td class="px-4 py-2">{{ $sn($p->involucion_normal, 'Normal', 'Anormal') }}</td>
                                <td class="px-4 py-2">{{ $sn($p->loquios_normales, 'Normales', 'Anormales') }}</td>
                                <td class="px-4 py-2">{{ $sn($p->lactancia_exclusiva, 'Sí', 'No') }}</td>
                                <td class="px-4 py-2">{{ $p->anticoncepcion?->etiqueta() ?? '—' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $p->proximo_control?->format('d/m/Y') ?? '—' }}</td>
                            </tr>
                            @if (filled($p->observaciones))
                                <tr><td></td><td colspan="9" class="px-4 pb-2 text-sm text-slate-600">{{ $p->observaciones }}</td></tr>
                            @endif
                        @empty
                            <tr><td colspan="10" class="px-4 py-6 text-center text-slate-500">Sin controles de puerperio.</td></tr>
                        @endforelse
                    </x-tabla>
                </div>
                @if ($enPuerperio)
                    <form method="POST" action="{{ route('historia.embarazos.puerperio', $embarazo) }}" class="space-y-3 self-start rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="font-semibold text-slate-800">Nuevo control de puerperio</h3>
                        <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="today()->toDateString()" :max="today()->toDateString()" />
                        <div class="grid grid-cols-3 gap-2">
                            <x-campo nombre="presion_sistolica" etiqueta="PA sist." tipo="number" />
                            <x-campo nombre="presion_diastolica" etiqueta="PA diast." tipo="number" />
                            <x-campo nombre="temperatura" etiqueta="Temp. °C" tipo="number" step="0.1" />
                        </div>
                        <x-seleccion nombre="involucion_normal" etiqueta="Involución uterina" :opciones="['1' => 'Normal', '0' => 'Anormal']" vacio="No evaluada" />
                        <x-seleccion nombre="loquios_normales" etiqueta="Loquios" :opciones="['1' => 'Normales', '0' => 'Anormales']" vacio="No evaluados" />
                        <x-seleccion nombre="lactancia_exclusiva" etiqueta="Lactancia materna exclusiva" :opciones="['1' => 'Sí', '0' => 'No']" vacio="No preguntado" />
                        <x-seleccion nombre="anticoncepcion" etiqueta="Método anticonceptivo elegido" :opciones="$metodos" vacio="No se habló" />
                        <x-casilla nombre="hierro" etiqueta="Se entregó sulfato ferroso" />
                        <x-campo nombre="proximo_control" etiqueta="Próximo control" tipo="date" :min="today()->addDay()->toDateString()" />
                        <div>
                            <label for="campo-obs-puerperio" class="block text-sm font-medium text-slate-700">Observaciones</label>
                            <textarea id="campo-obs-puerperio" name="observaciones" rows="2" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('observaciones') }}</textarea>
                        </div>
                        <x-boton>Registrar control</x-boton>
                    </form>
                @endif
            </div>
        </section>
    @endif

    @if ($embarazo->enCurso())
        <div class="grid gap-6 lg:grid-cols-3">
            <form method="POST" action="{{ route('historia.embarazos.control', $embarazo) }}"
                  class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                @csrf
                <h2 class="font-semibold text-slate-800">Nuevo control</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div>
                        <label for="campo-fecha" class="block text-xs font-medium text-slate-600">Fecha</label>
                        <input id="campo-fecha" name="fecha" type="date" max="{{ today()->toDateString() }}" value="{{ old('fecha', today()->toDateString()) }}" class="{{ $numero }}">
                    </div>
                    @foreach ([
                        ['peso', 'Peso', 'kg', '0.01'],
                        ['presion_sistolica', 'PA sistólica', 'mmHg', '1'],
                        ['presion_diastolica', 'PA diastólica', 'mmHg', '1'],
                        ['altura_uterina', 'Altura uterina', 'cm', '1'],
                        ['fcf', 'FCF', 'lpm', '1'],
                    ] as [$campo, $etiqueta, $unidad, $paso])
                        <div>
                            <label for="campo-{{ $campo }}" class="block text-xs font-medium text-slate-600">{{ $etiqueta }} <span class="text-slate-400">({{ $unidad }})</span></label>
                            <input id="campo-{{ $campo }}" name="{{ $campo }}" type="number" step="{{ $paso }}" inputmode="decimal"
                                   value="{{ old($campo) }}" class="{{ $numero }} @error($campo) border-red-400 @enderror">
                        </div>
                    @endforeach
                    <div>
                        <label for="campo-presentacion" class="block text-xs font-medium text-slate-600">Presentación</label>
                        <select id="campo-presentacion" name="presentacion" class="{{ $numero }} bg-white">
                            <option value="">—</option>
                            @foreach ($presentaciones as $valor => $texto)
                                <option value="{{ $valor }}" @selected(old('presentacion') === $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="campo-movimientos_fetales" class="block text-xs font-medium text-slate-600">Movimientos fetales</label>
                        <select id="campo-movimientos_fetales" name="movimientos_fetales" class="{{ $numero }} bg-white">
                            <option value="">No evaluado</option>
                            <option value="1" @selected(old('movimientos_fetales') === '1')>Presentes</option>
                            <option value="0" @selected(old('movimientos_fetales') === '0')>Ausentes</option>
                        </select>
                    </div>
                </div>
                <x-campo nombre="proximo_control" etiqueta="Próximo control" tipo="date" :valor="$sugerido?->toDateString()" :min="today()->addDay()->toDateString()"
                         ayuda="Sugerido según la edad gestacional; cámbialo si hace falta. Se avisa por SMS el día antes si la paciente lo aceptó." />
                <div class="flex flex-wrap gap-6">
                    <x-casilla nombre="edema" etiqueta="Edema" />
                    <x-casilla nombre="hierro" etiqueta="Se entregó sulfato ferroso" />
                </div>
                <div>
                    <label for="campo-observaciones" class="block text-sm font-medium text-slate-700">Observaciones</label>
                    <textarea id="campo-observaciones" name="observaciones" rows="2" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('observaciones') }}</textarea>
                </div>
                <x-boton>Registrar control</x-boton>
            </form>

            <form method="POST" action="{{ route('historia.embarazos.cerrar', $embarazo) }}"
                  class="space-y-4 self-start rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
                  onsubmit="return confirm('¿Cerrar este embarazo? Ya no se podrán agregar controles.')">
                @csrf
                <h2 class="font-semibold text-slate-800">Cerrar sin parto</h2>
                <p class="text-sm text-slate-600">Si terminó en parto o cesárea, usa «Registrar el parto».</p>
                <x-seleccion nombre="desenlace" etiqueta="Motivo" :opciones="$desenlaces" vacio="Elige…" />
                <x-campo nombre="terminado_en" etiqueta="Fecha" tipo="date" :max="today()->toDateString()" />
                <x-boton variante="secundario">Cerrar embarazo</x-boton>
            </form>
        </div>
    @endif
</x-layouts.app>
