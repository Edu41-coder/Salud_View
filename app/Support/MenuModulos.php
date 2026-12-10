<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Registro de las entradas de menú que aporta cada módulo activo.
 * Así el núcleo muestra los módulos sin conocerlos: cada módulo se registra
 * desde su ServiceProvider.
 */
class MenuModulos
{
    /** @var array<string, array{nombre: string, descripcion: string, ruta: string}> */
    private array $entradas = [];

    /** @var array<string, string> clave => habilidad (Gate) que hace falta para ver la entrada */
    private array $permisos = [];

    /**
     * @param  string|null  $permiso  Habilidad del Gate; sin ella, la entrada la ven todos.
     */
    public function registrar(string $clave, string $nombre, string $descripcion, string $ruta, ?string $permiso = null): void
    {
        $this->entradas[$clave] = compact('nombre', 'descripcion', 'ruta');

        if ($permiso !== null) {
            $this->permisos[$clave] = $permiso;
        }
    }

    /**
     * Todas las entradas o, con un usuario, solo las que puede usar.
     *
     * @return array<string, array{nombre: string, descripcion: string, ruta: string}>
     */
    public function entradas(?User $usuario = null): array
    {
        if (! $usuario) {
            return $this->entradas;
        }

        return array_filter(
            $this->entradas,
            fn (string $clave) => ! isset($this->permisos[$clave]) || Gate::forUser($usuario)->allows($this->permisos[$clave]),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
