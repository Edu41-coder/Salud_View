{{-- Filtro de ámbito del consolidado: el administrador central elige departamento y municipio. --}}
@props(['ambito', 'departamentos'])
@if ($ambito->fijo)
    <p class="pb-2 text-sm font-medium text-slate-700">{{ $ambito->etiqueta() }}</p>
@else
    <div class="min-w-48">
        <x-seleccion nombre="departamento" etiqueta="Departamento" :opciones="$departamentos" :valor="$ambito->departamento" vacio="Todos" />
    </div>
    @if ($ambito->departamento)
        <div class="min-w-48">
            <x-seleccion nombre="municipio" etiqueta="Municipio" :opciones="$ambito->municipios()" :valor="$ambito->municipio" vacio="Todos" />
        </div>
    @endif
@endif
