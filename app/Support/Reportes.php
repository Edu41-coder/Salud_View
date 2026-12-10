<?php

namespace App\Support;

use App\Models\User;
use App\Support\Cifras\PeriodoCifras;
use Closure;
use Illuminate\Support\Facades\Gate;

/**
 * Registro de los reportes que aporta cada módulo activo (Etapa 10). La página
 * «Reportes» del núcleo los lista sin conocer a los módulos, igual que MenuModulos.
 *
 * Un reporte solo muestra cifras: nunca nombres, documentos ni datos de una persona.
 *
 * Un reporte «consolidable» (Etapa 11) además entrega sus cifras de un periodo como un
 * arreglo de números que se puede sumar entre centros: el centro las calcula y las sube,
 * y el central las suma por municipio y las muestra con la vista del módulo.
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

    /** @var array<string, array{clave: string, grupo: string, nombre: string, descripcion: string, periodicidad: string, generador: Closure, vista: string}> */
    private array $consolidables = [];

    /**
     * @param  string  $periodicidad  PeriodoCifras::MES o PeriodoCifras::SEMANA
     * @param  Closure(string, Periodo): array<string, mixed>  $generador  (centro_id, periodo) => cifras sumables:
     *                                                                     arreglos con claves de texto y números en las hojas
     * @param  string  $vista  Vista del módulo que muestra el consolidado
     */
    public function registrarConsolidado(string $clave, string $grupo, string $nombre, string $descripcion, string $periodicidad, Closure $generador, string $vista): void
    {
        abort_unless(in_array($periodicidad, [PeriodoCifras::MES, PeriodoCifras::SEMANA], true), 500, "Periodicidad desconocida: {$periodicidad}");

        $this->consolidables[$clave] = compact('clave', 'grupo', 'nombre', 'descripcion', 'periodicidad', 'generador', 'vista');
    }

    /** @return array<string, array{clave: string, grupo: string, nombre: string, descripcion: string, periodicidad: string, generador: Closure, vista: string}> */
    public function consolidables(): array
    {
        return $this->consolidables;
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
