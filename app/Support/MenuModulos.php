<?php

namespace App\Support;

/**
 * Registro de las entradas de menú que aporta cada módulo activo.
 * Así el núcleo muestra los módulos sin conocerlos: cada módulo se registra
 * desde su ServiceProvider.
 */
class MenuModulos
{
    /** @var array<string, array{nombre: string, descripcion: string, ruta: string}> */
    private array $entradas = [];

    public function registrar(string $clave, string $nombre, string $descripcion, string $ruta): void
    {
        $this->entradas[$clave] = compact('nombre', 'descripcion', 'ruta');
    }

    /**
     * @return array<string, array{nombre: string, descripcion: string, ruta: string}>
     */
    public function entradas(): array
    {
        return $this->entradas;
    }
}
