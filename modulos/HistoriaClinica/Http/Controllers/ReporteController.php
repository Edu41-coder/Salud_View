<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Enums\GrupoEtario;
use App\Enums\Sexo;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Periodo;
use App\Support\SemanaEpidemiologica;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Services\ReportesClinicos;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reportes de consulta externa del centro del usuario (Gate historia.reportes: sus
 * profesionales y su administrador). Con ?formato=csv se descargan para Excel.
 */
class ReporteController extends Controller
{
    public function __construct(private readonly ReportesClinicos $reportes) {}

    public function produccion(Request $request): View|StreamedResponse
    {
        $periodo = Periodo::desdeSolicitud($request);
        $datos = $this->reportes->produccion($request->user()->centro_id, $periodo);

        if ($request->query('formato') === 'csv') {
            $filas = [['Tipo', 'Grupo de edad', ...array_map(fn (Sexo $s) => $s->etiqueta(), Sexo::cases()), 'Total']];
            foreach (['nuevas' => 'Nueva', 'repetidas' => 'Repetida'] as $clave => $tipo) {
                $filas = [...$filas, ...$this->filasMatriz($tipo, $datos[$clave])];
            }
            $filas[] = [];
            $filas[] = ['Servicio', 'Nuevas', 'Repetidas', 'Total'];
            foreach ($datos['servicios'] as $s) {
                $filas[] = [$s['nombre'], $s['nuevas'], $s['repetidas'], $s['nuevas'] + $s['repetidas']];
            }
            $filas[] = [];
            $filas[] = ['Profesional', 'Nuevas', 'Repetidas', 'Total'];
            foreach ($datos['profesionales'] as $p) {
                $filas[] = [$p['nombre'], $p['nuevas'], $p['repetidas'], $p['nuevas'] + $p['repetidas']];
            }

            return Csv::descargar($this->nombre($request, 'produccion', $periodo->sufijo()), $filas);
        }

        return view('historia::reportes.produccion', compact('periodo', 'datos'));
    }

    public function morbilidad(Request $request): View|StreamedResponse
    {
        $periodo = Periodo::desdeSolicitud($request);
        $todos = $request->boolean('todos');
        $causas = $this->reportes->morbilidad($request->user()->centro_id, $periodo, $todos);

        if ($request->query('formato') === 'csv') {
            $columnas = [];
            foreach (GrupoEtario::cases() as $grupo) {
                foreach (Sexo::cases() as $sexo) {
                    $columnas[] = $grupo->etiqueta().' '.$sexo->value;
                }
            }

            $filas = [['CIE-10', 'Diagnóstico', ...$columnas, 'Femenino', 'Masculino', 'Total']];
            foreach ($causas as $c) {
                $filas[] = [$c['codigo'], $c['descripcion'], ...array_merge(...array_map('array_values', array_values($c['matriz']))), $c['F'], $c['M'], $c['total']];
            }

            return Csv::descargar($this->nombre($request, $todos ? 'morbilidad-todos' : 'morbilidad', $periodo->sufijo()), $filas);
        }

        return view('historia::reportes.morbilidad', [
            'periodo' => $periodo,
            'todos' => $todos,
            'causas' => array_slice($causas, 0, (int) config('historia.morbilidad_en_pantalla', 20)),
            'totalCausas' => count($causas),
            'totalCasos' => array_sum(array_column($causas, 'total')),
        ]);
    }

    public function vigilancia(Request $request): View|StreamedResponse
    {
        // Por defecto, la última semana completa: la que se notifica.
        $semana = SemanaEpidemiologica::desdeTexto($request->query('semana'))
            ?? SemanaEpidemiologica::deFecha(today())->anterior();
        abort_if($semana->inicio->isFuture(), 422, 'Esa semana todavía no empezó.');

        $eventos = $this->reportes->vigilancia($request->user()->centro_id, $semana);

        if ($request->query('formato') === 'csv') {
            $filas = [['Semana', 'Evento', 'Códigos CIE-10', 'Grupo de edad', ...array_map(fn (Sexo $s) => $s->etiqueta(), Sexo::cases()), 'Total']];
            foreach ($eventos as $e) {
                foreach ($this->filasMatriz($e['evento'], $e['matriz']) as $fila) {
                    $filas[] = [$semana->clave(), $fila[0], $e['codigos'], ...array_slice($fila, 1)];
                }
            }

            return Csv::descargar($this->nombre($request, 'vigilancia', 'semana-'.$semana->clave()), $filas);
        }

        $semanas = [];
        for ($s = SemanaEpidemiologica::deFecha(today()), $i = 0; $i < 26; $s = $s->anterior(), $i++) {
            $semanas[$s->clave()] = $s->etiqueta();
        }

        return view('historia::reportes.vigilancia', compact('semana', 'eventos', 'semanas'));
    }

    /**
     * @param  array<string, array<string, int>>  $matriz
     * @return list<array<int, mixed>>
     */
    private function filasMatriz(string $titulo, array $matriz): array
    {
        $filas = [];
        foreach (GrupoEtario::cases() as $grupo) {
            $filas[] = [$titulo, $grupo->etiqueta(), ...array_values($matriz[$grupo->value]), array_sum($matriz[$grupo->value])];
        }

        return $filas;
    }

    private function nombre(Request $request, string $reporte, string $sufijo): string
    {
        return $reporte.'-'.$request->user()->centro->codigo.'-'.$sufijo.'.csv';
    }
}
