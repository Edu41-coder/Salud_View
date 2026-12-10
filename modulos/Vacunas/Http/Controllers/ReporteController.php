<?php

namespace Modulos\Vacunas\Http\Controllers;

use App\Enums\GrupoEtario;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Periodo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\Vacunas\Models\EsquemaDosis;
use Modulos\Vacunas\Services\ReporteVacunas;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dosis aplicadas en el centro por vacuna, dosis y grupo de edad (pantalla y CSV).
 */
class ReporteController extends Controller
{
    public function __invoke(Request $request, ReporteVacunas $reporte): View|StreamedResponse
    {
        $periodo = Periodo::desdeSolicitud($request);
        $datos = $reporte->dosis($request->user()->centro_id, $periodo);
        $filas = self::filas($datos);

        if ($request->query('formato') === 'csv') {
            $csv = [['Vacuna', 'Dosis', ...array_map(fn (GrupoEtario $g) => $g->etiqueta(), GrupoEtario::cases()), 'Total']];
            foreach ($filas as $f) {
                $csv[] = [$f['nombre'], $f['etiqueta'], ...array_map(fn (GrupoEtario $g) => $f['grupos'][$g->value] ?? 0, GrupoEtario::cases()), $f['total']];
            }

            return Csv::descargar('vacunas-'.$request->user()->centro->codigo.'-'.$periodo->sufijo().'.csv', $csv);
        }

        return view('vacunas::reporte', compact('periodo', 'datos', 'filas'));
    }

    /**
     * Filas en el orden del esquema, con los nombres (las cifras solo traen códigos).
     *
     * @param  array{dosis: array<string, array{total: int, grupos: array<string, int>}>}  $datos
     * @return list<array{nombre: string, etiqueta: string, total: int, grupos: array<string, int>}>
     */
    public static function filas(array $datos): array
    {
        $esquema = EsquemaDosis::orderBy('orden')->get()->keyBy(fn (EsquemaDosis $e) => "{$e->vacuna}|{$e->dosis}");
        $filas = [];

        foreach ($esquema as $clave => $e) {
            if (isset($datos['dosis'][$clave])) {
                $filas[] = ['nombre' => $e->vacuna_nombre, 'etiqueta' => $e->etiqueta, ...$datos['dosis'][$clave]];
            }
        }
        // Dosis que ya no están en el esquema de esta instalación: con su código.
        foreach (array_diff_key($datos['dosis'] ?? [], $esquema->all()) as $clave => $d) {
            [$vacuna, $numero] = explode('|', (string) $clave);
            $filas[] = ['nombre' => $vacuna, 'etiqueta' => "Dosis {$numero}", ...$d];
        }

        return $filas;
    }
}
