<x-layouts.app :titulo="'Receta · '.$receta->paciente->nombre_completo">
    <x-encabezado :titulo="$receta->paciente->nombre_completo"
                  :subtitulo="$receta->paciente->documento.' · '.$receta->paciente->edad.' años · recetó '.$receta->quien_receto.' · '.$receta->emitida_en->format('d/m/Y H:i')">
        @include('farmacia::partes.estado-receta', ['estado' => $receta->estado])
    </x-encabezado>
    @include('farmacia::partes.menu')
    @include('farmacia::partes.errores')

    <p class="mb-4 text-sm text-slate-600">Compara el nombre y el documento con el carnet de quien recoge. Se entrega del lote que vence primero; los vencidos nunca se entregan.</p>

    <form method="POST" action="{{ route('farmacia.recetas.dispensar', $receta) }}">
        @csrf
        <x-tabla :columnas="['Recetado', 'Indicaciones', 'Pedido', 'Entregado', 'Se entrega', 'Cantidad']">
            @foreach ($receta->items as $item)
                @php
                    $faltante = $item->faltante();
                    $elegido = old("entregas.{$item->id}.medicamento_id", $item->medicamento_id);
                    $hay = $elegido ? (int) ($disponible[$elegido] ?? 0) : null;
                    $sugerida = $receta->estado->abierta() && ! $item->completo() ? min($faltante ?? 0, $hay ?? 0) : 0;
                @endphp
                <tr class="align-top">
                    <td class="px-4 py-3 font-medium text-slate-800">{{ $item->medicamento_texto }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $item->indicaciones ?: '—' }}</td>
                    <td class="px-4 py-3">{{ $item->cantidad_prescrita ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $item->cantidad_entregada }}</td>
                    @if ($receta->estado->abierta() && ! $item->completo())
                        <td class="px-4 py-3">
                            <select name="entregas[{{ $item->id }}][medicamento_id]" aria-label="Medicamento que se entrega por {{ $item->medicamento_texto }}"
                                    class="block w-80 rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                <option value="">Elegir del catálogo…</option>
                                @foreach ($medicamentos as $id => $texto)
                                    <option value="{{ $id }}" @selected((string) $elegido === (string) $id)>{{ $texto }}</option>
                                @endforeach
                            </select>
                            @unless ($item->medicamento_id)
                                <p class="mt-1 text-xs text-amber-700">Confirma a qué medicamento del catálogo corresponde.</p>
                            @endunless
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" min="0" name="entregas[{{ $item->id }}][cantidad]" aria-label="Cantidad de {{ $item->medicamento_texto }}"
                                   value="{{ old("entregas.{$item->id}.cantidad", $sugerida ?: '') }}" class="block w-24 rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                        </td>
                    @else
                        <td class="px-4 py-3 text-slate-600">{{ $item->medicamento?->nombre ?? '—' }}</td>
                        <td class="px-4 py-3 text-emerald-700">{{ $item->completo() ? 'Completo' : '' }}</td>
                    @endif
                </tr>
            @endforeach
        </x-tabla>

        @if ($receta->estado->abierta())
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-boton>Registrar entrega</x-boton>
                <p class="text-sm text-slate-500">Si no hay todo, entrega lo que haya: la receta queda como entrega parcial.</p>
            </div>
        @endif
    </form>

    @if ($receta->estado->abierta())
        <form method="POST" action="{{ route('farmacia.recetas.cerrar', $receta) }}" class="mt-6"
              onsubmit="return confirm('¿Cerrar la receta sin entregar lo que falta?')">
            @csrf
            <button class="text-sm text-red-600 hover:underline">Cerrar sin completar</button>
        </form>
    @endif

    @if ($receta->dispensaciones->isNotEmpty())
        <h2 class="mb-2 mt-8 font-semibold text-slate-800">Entregas</h2>
        <x-tabla :columnas="['Fecha', 'Entregó', 'Lotes']">
            @foreach ($receta->dispensaciones as $dispensacion)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $dispensacion->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-2">{{ $dispensacion->usuario?->name ?? '—' }}</td>
                    <td class="px-4 py-2 text-slate-600">
                        @foreach ($dispensacion->movimientos as $movimiento)
                            <span class="mr-3 whitespace-nowrap">{{ -$movimiento->cantidad }} del lote <span class="font-mono">{{ $movimiento->lote->numero }}</span></span>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </x-tabla>
    @endif
</x-layouts.app>
