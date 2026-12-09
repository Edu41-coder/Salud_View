@php($editando = $servicio->exists)
<x-layouts.app :titulo="$editando ? 'Editar servicio' : 'Nuevo servicio'">
    <x-encabezado :titulo="$editando ? 'Editar '.$servicio->nombre : 'Nuevo servicio'" />

    <x-formulario :accion="$editando ? route('admin.servicios.update', $servicio) : route('admin.servicios.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="route('admin.servicios.index')">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-campo nombre="codigo" etiqueta="Código" :valor="$servicio->codigo" placeholder="MGEN" required />
            <div class="sm:col-span-2"><x-campo nombre="nombre" etiqueta="Nombre" :valor="$servicio->nombre" required /></div>
        </div>
        <x-casilla nombre="activo" etiqueta="Servicio activo" :marcado="$servicio->activo" />
    </x-formulario>
</x-layouts.app>
