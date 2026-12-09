@php($editando = $centroServicio->exists)
<x-layouts.app :titulo="$editando ? 'Editar servicio del centro' : 'Habilitar servicio'">
    <x-encabezado :titulo="$editando ? 'Editar servicio del centro' : 'Habilitar servicio'" />

    <x-formulario :accion="$editando ? route('centro-servicios.update', $centroServicio) : route('centro-servicios.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="route('centro-servicios.index')">
        <x-seleccion nombre="servicio_id" etiqueta="Servicio" :opciones="$servicios" :valor="$centroServicio->servicio_id" vacio="Elegir…" required />
        <x-campo nombre="prefijo_turno" etiqueta="Letra de turno" :valor="$centroServicio->prefijo_turno"
                 maxlength="2" class="uppercase" ayuda="Una o dos letras. Los turnos de este servicio serán A-001, A-002…" required />
        <x-casilla nombre="activo" etiqueta="Servicio activo en el centro" :marcado="$centroServicio->activo" />
    </x-formulario>
</x-layouts.app>
