@php($editando = $medicamento->exists)
<x-layouts.app :titulo="$editando ? 'Editar medicamento' : 'Nuevo medicamento'">
    <x-encabezado :titulo="$editando ? 'Editar medicamento' : 'Nuevo medicamento'" />
    @include('farmacia::partes.menu')

    <x-formulario :accion="$editando ? route('farmacia.medicamentos.update', $medicamento) : route('farmacia.medicamentos.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="route('farmacia.medicamentos.index')">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2"><x-campo nombre="nombre_generico" etiqueta="Nombre genérico" :valor="$medicamento->nombre_generico" required /></div>
            <x-campo nombre="codigo_liname" etiqueta="Código LINAME" :valor="$medicamento->codigo_liname" ayuda="Opcional." />
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-campo nombre="concentracion" etiqueta="Concentración" :valor="$medicamento->concentracion" placeholder="500 mg" />
            <x-campo nombre="forma_farmaceutica" etiqueta="Forma farmacéutica" :valor="$medicamento->forma_farmaceutica" placeholder="comprimido" />
            <x-campo nombre="unidad" etiqueta="Unidad de entrega" :valor="$medicamento->unidad" placeholder="comprimido, frasco, ampolla…" required />
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-campo nombre="stock_minimo" etiqueta="Stock mínimo" tipo="number" min="0" :valor="$medicamento->stock_minimo"
                     ayuda="Por debajo, aparece en las alertas. 0 = sin alerta." required />
        </div>
        <x-casilla nombre="activo" etiqueta="Activo (se puede ingresar y entregar)" :marcado="$medicamento->activo" />
    </x-formulario>
</x-layouts.app>
