<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Registro de los reportes que aporta cada módulo activo (Etapa 10). La página
 * «Reportes» del núcleo los lista sin conocer a los módulos, igual que MenuModulos.
 *
 * Un reporte solo muestra cifras: nunca nombres, documentos ni datos de una persona.
 */
class Reportes
{
    /** @var array<string, array{grupo: string, nombre: string, descripcion: string, ruta: string, permiso: ?string}> */
    private array $reportes = [];

    /**
     * @param  string  $grupo  Módulo o tema con el que se agrupa en la página.
     * @param  string|null  $permiso  Habilidad del Gate; sin ella, el reporte lo ven todos.
     */
    public function registrar(string $clave, string $grupo, string $nombre, string $descripcion, string $ruta, ?string $permiso = null): void
    {
        $this->reportes[$clave] = compact('grupo', 'nombre', 'descripcion', 'ruta', 'permiso');
    }

    /**
     * Reportes que puede ver el usuario, agrupados.
     *
     * @return array<string, list<array{grupo: string, nombre: string, descripcion: string, ruta: string, permiso: ?string}>>
     */
    public function para(User $usuario): array
    {
        $grupos = [];

        foreach ($this->reportes as $reporte) {
            if ($reporte['permiso'] === null || Gate::forUser($usuario)->allows($reporte['permiso'])) {
                $grupos[$reporte['grupo']][] = $reporte;
            }
        }

        return $grupos;
    }
}
