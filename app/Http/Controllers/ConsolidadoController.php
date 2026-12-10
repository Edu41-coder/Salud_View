<?php

namespace App\Http\Controllers;

use App\Enums\Departamento;
use App\Models\Cifra;
use App\Support\Cifras\Ambito;
use App\Support\Cifras\Consolidador;
use App\Support\Cifras\PeriodoCifras;
use App\Support\Reportes;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Consolidado municipal en el central (Etapa 11): las cifras que mandan los centros,
 * sumadas por municipio o departamento. Solo números.
 */
class ConsolidadoController extends Controller
{
    private const MESES = 12;

    private const SEMANAS = 26;

    public function __construct(private readonly Reportes $reportes) {}

    public function index(Request $request): View
    {
        $this->authorize('consolidado.ver');

        $ambito = Ambito::para($request->user(), $request);
        $meses = PeriodoCifras::recientes(PeriodoCifras::MES, self::MESES);
        $mes = in_array($request->query('periodo'), $meses, true) ? $request->query('periodo') : $meses[1]; // por defecto, el mes cerrado
        $semana = PeriodoCifras::recientes(PeriodoCifras::SEMANA, 2)[1]; // la última semana completa

        $centros = $ambito->centros();
        $consolidables = $this->reportes->consolidables();
        $periodos = array_map(fn (array $r) => $r['periodicidad'] === PeriodoCifras::SEMANA ? $semana : $mes, $consolidables);

        // Completitud: qué centro ya mandó cada reporte del periodo.
        $recibidas = Cifra::whereIn('centro_id', $centros->pluck('id'))
            ->where(function ($q) use ($periodos) {
                foreach ($periodos as $reporte => $periodo) {
                    $q->orWhere(fn ($q) => $q->where('reporte', $reporte)->where('periodo', $periodo));
                }
            })
            ->get(['centro_id', 'reporte', 'generado_en'])
            ->groupBy('centro_id')
            ->map(fn ($cifras) => $cifras->keyBy('reporte'));

        return view('consolidado.index', [
            'ambito' => $ambito,
            'departamentos' => Departamento::opciones(),
            'meses' => array_combine($meses, array_map(PeriodoCifras::etiqueta(...), $meses)),
            'mes' => $mes,
            'periodos' => $periodos,
            'centros' => $centros,
            'consolidables' => $consolidables,
            'recibidas' => $recibidas,
        ]);
    }

    public function show(Request $request, Consolidador $consolidador, string $reporte): View
    {
        $this->authorize('consolidado.ver');

        $definicion = $this->reportes->consolidables()[$reporte] ?? abort(404);
        $ambito = Ambito::para($request->user(), $request);

        $semanal = $definicion['periodicidad'] === PeriodoCifras::SEMANA;
        $opciones = PeriodoCifras::recientes($definicion['periodicidad'], $semanal ? self::SEMANAS : self::MESES);
        $periodo = in_array($request->query('periodo'), $opciones, true) ? $request->query('periodo') : $opciones[1];

        $centros = $ambito->centros();

        return view($definicion['vista'], $consolidador->consolidar($reporte, $periodo, $centros) + [
            'contexto' => [
                'reporte' => $definicion,
                'ambito' => $ambito,
                'periodo' => $periodo,
                'etiquetaPeriodo' => PeriodoCifras::etiqueta($periodo),
                'periodos' => array_combine($opciones, array_map(PeriodoCifras::etiqueta(...), $opciones)),
                'departamentos' => Departamento::opciones(),
            ],
            'centros' => $centros->keyBy('id'),
            'rango' => PeriodoCifras::rango($periodo),
        ]);
    }
}
