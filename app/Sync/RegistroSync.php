<?php

namespace App\Sync;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Tablas que se sincronizan. El núcleo registra las suyas (SyncServiceProvider) y cada
 * módulo las propias desde su ServiceProvider: el núcleo no conoce los módulos.
 */
class RegistroSync
{
    /** @var array<string, EntidadSync> */
    private array $entidades = [];

    public function registrar(EntidadSync $entidad): void
    {
        $this->entidades[$entidad->nombre()] = $entidad;
    }

    public function existe(string $nombre): bool
    {
        return isset($this->entidades[$nombre]);
    }

    public function get(string $nombre): EntidadSync
    {
        return $this->entidades[$nombre] ?? throw new InvalidArgumentException("Entidad de sincronización desconocida: {$nombre}");
    }

    public function deModelo(Model $modelo): ?EntidadSync
    {
        return $this->entidades[$modelo->getTable()] ?? null;
    }

    /**
     * @return list<EntidadSync> En orden de dependencias (primero lo que otros referencian).
     */
    public function todas(): array
    {
        $entidades = array_values($this->entidades);
        usort($entidades, fn (EntidadSync $a, EntidadSync $b) => [$a->orden, $a->nombre()] <=> [$b->orden, $b->nombre()]);

        return $entidades;
    }
}
