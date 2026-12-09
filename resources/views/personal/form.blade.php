@php($editando = $profesional->exists)
<x-layouts.app :titulo="$editando ? 'Editar profesional' : 'Nuevo profesional'">
    <x-encabezado :titulo="$editando ? 'Editar '.$profesional->nombre_completo : 'Nuevo profesional'"
                  subtitulo="Para que pueda ingresar al sistema, créale una cuenta en Usuarios." />

    <x-formulario :accion="$editando ? route('personal.update', $profesional) : route('personal.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="route('personal.index')">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="nombres" etiqueta="Nombres" :valor="$profesional->nombres" required />
            <x-campo nombre="apellidos" etiqueta="Apellidos" :valor="$profesional->apellidos" required />
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-campo nombre="ci" etiqueta="CI" :valor="$profesional->ci" placeholder="7845123" required />
            <x-seleccion nombre="profesion" etiqueta="Profesión" :opciones="$profesiones" :valor="$profesional->profesion" vacio="Elegir…" required />
            <x-campo nombre="matricula_profesional" etiqueta="Matrícula profesional" :valor="$profesional->matricula_profesional" />
        </div>
        <x-casilla nombre="activo" etiqueta="Profesional activo" :marcado="$profesional->activo" />
    </x-formulario>
</x-layouts.app>
