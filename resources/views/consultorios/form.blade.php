@php($editando = $consultorio->exists)
<x-layouts.app :titulo="$editando ? 'Editar consultorio' : 'Nuevo consultorio'">
    <x-encabezado :titulo="$editando ? 'Editar '.$consultorio->nombre : 'Nuevo consultorio'" />

    <x-formulario :accion="$editando ? route('consultorios.update', $consultorio) : route('consultorios.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="route('consultorios.index')">
        <x-campo nombre="nombre" etiqueta="Nombre" :valor="$consultorio->nombre" placeholder="Consultorio 3" required />
        <x-casilla nombre="activo" etiqueta="Consultorio activo" :marcado="$consultorio->activo" />
    </x-formulario>

    @if ($editando)
        <form method="POST" action="{{ route('consultorios.destroy', $consultorio) }}" class="mt-4"
              onsubmit="return confirm('¿Eliminar este consultorio?')">
            @csrf
            @method('DELETE')
            <x-boton variante="peligro">Eliminar consultorio</x-boton>
        </form>
    @endif
</x-layouts.app>
