@php($editando = $centro->exists)
<x-layouts.app :titulo="$editando ? 'Editar centro' : 'Nuevo centro'">
    <x-encabezado :titulo="$editando ? 'Editar '.$centro->codigo : 'Nuevo centro'"
                  subtitulo="El nivel de atención se deduce del tipo de establecimiento." />

    <x-formulario :accion="$editando ? route('admin.centros.update', $centro) : route('admin.centros.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="route('admin.centros.index')">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-campo nombre="codigo" etiqueta="Código" :valor="$centro->codigo" placeholder="CS-045" required />
            <div class="sm:col-span-2"><x-campo nombre="nombre" etiqueta="Nombre" :valor="$centro->nombre" required /></div>
        </div>
        <x-seleccion nombre="tipo" etiqueta="Tipo de establecimiento" :opciones="$tipos" :valor="$centro->tipo" vacio="Elegir…" required />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-seleccion nombre="departamento" etiqueta="Departamento" :opciones="$departamentos" :valor="$centro->departamento" vacio="Elegir…" required />
            <x-campo nombre="municipio" etiqueta="Municipio" :valor="$centro->municipio" required />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="direccion" etiqueta="Dirección" :valor="$centro->direccion" />
            <x-campo nombre="telefono" etiqueta="Teléfono" :valor="$centro->telefono" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="latitud" etiqueta="Latitud" :valor="$centro->latitud" ayuda="Opcional. Ej.: -16.5000000" />
            <x-campo nombre="longitud" etiqueta="Longitud" :valor="$centro->longitud" ayuda="Opcional. Ej.: -68.1500000" />
        </div>
        <x-casilla nombre="activo" etiqueta="Centro activo" :marcado="$centro->activo" />
    </x-formulario>
</x-layouts.app>
