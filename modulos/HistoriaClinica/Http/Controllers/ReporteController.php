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
use Modulos\HistoriaClinica\Enums\AtendidoPor;
use Modulos\HistoriaClinica\Enums\ExamenPrenatal;
use Modulos\HistoriaClinica\Enums\LugarParto;
use Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria;
use Modulos\HistoriaClinica\Enums\TipoParto;
use Modulos\HistoriaClinica\Models\EsquemaSuplemento;
use Modulos\HistoriaClinica\Services\ReporteEnfermeria;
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

    public function programas(Request $request): View|StreamedResponse
    {
        $periodo = Periodo::desdeSolicitud($request);
        $datos = $this->reportes->programas($request->user()->centro_id, $periodo);

        if ($request->query('formato') === 'csv') {
            return Csv::descargar($this->nombre($request, 'programas', $periodo->sufijo()), self::filasProgramas($datos));
        }

        return view('historia::reportes.programas', compact('periodo', 'datos'));
    }

    /** Atención de enfermería (Etapa 18): atenciones por edad y sexo, y procedimientos. */
    public function enfermeria(Request $request, ReporteEnfermeria $reporte): View|StreamedResponse
    {
        $periodo = Periodo::desdeSolicitud($request);
        $datos = $reporte->cifras($request->user()->centro_id, $periodo);

        if ($request->query('formato') === 'csv') {
            $filas = [['Tipo', 'Grupo de edad', ...array_map(fn (Sexo $s) => $s->etiqueta(), Sexo::cases()), 'Total']];
            foreach (['nuevas' => 'Nueva', 'repetidas' => 'Repetida'] as $clave => $tipo) {
                $filas = [...$filas, ...$this->filasMatriz($tipo, $datos[$clave])];
            }
            $filas[] = [];
            $filas[] = ['Procedimiento', 'Cantidad'];
            foreach (ProcedimientoEnfermeria::cases() as $p) {
                $filas[] = [$p->etiqueta(), $datos['procedimientos'][$p->value] ?? 0];
            }
            $filas[] = ['Atenciones con medicamentos pedidos a farmacia', $datos['totales']['con_receta']];

            return Csv::descargar($this->nombre($request, 'enfermeria', $periodo->sufijo()), $filas);
        }

        return view('historia::reportes.enfermeria', compact('periodo', 'datos'));
    }

    /**
     * Filas del CSV de programas (también las usa el consolidado).
     *
     * @param  array<string, mixed>  $datos
     * @return list<array<int, mixed>>
     */
    public static function filasProgramas(array $datos): array
    {
        $p = $datos['prenatal'] ?? [];
        $c = $datos['crecimiento'] ?? [];

        $filas = [['Control prenatal', 'Cantidad']];
        foreach (self::ETIQUETAS_PRENATAL as $clave => $texto) {
            $filas[] = [$texto, $p[$clave] ?? 0];
        }
        $filas[] = [];
        $filas[] = ['Controles prenatales nuevos por edad de la madre', 'Cantidad'];
        foreach (GrupoEtario::cases() as $grupo) {
            if ($n = $p['nuevas_por_edad'][$grupo->value] ?? 0) {
                $filas[] = [$grupo->etiqueta(), $n];
            }
        }
        $filas[] = [];
        $filas[] = ['Crecimiento: grupo de edad', 'Nuevos', 'Repetidos', 'Total'];
        foreach (self::GRUPOS_CRECIMIENTO as $clave => $texto) {
            $nuevos = $c['por_edad'][$clave]['nuevos'] ?? 0;
            $repetidos = $c['por_edad'][$clave]['repetidos'] ?? 0;
            $filas[] = [$texto, $nuevos, $repetidos, $nuevos + $repetidos];
        }
        $filas[] = [];
        $filas[] = ['Estado nutricional (peso para la talla)', 'Controles'];
        foreach (self::ETIQUETAS_NUTRICION as $clave => $texto) {
            $filas[] = [$texto, $c['peso_talla'][$clave] ?? 0];
        }
        $filas[] = ['Talla baja (talla para la edad < −2 DE)', $c['talla_baja'] ?? 0];
        $filas[] = ['Bajo peso (peso para la edad < −2 DE)', $c['bajo_peso'] ?? 0];

        $parto = $datos['parto'] ?? [];
        $filas[] = [];
        $filas[] = ['Parto', 'Cantidad'];
        foreach (self::ETIQUETAS_PARTO as $clave => $texto) {
            $filas[] = [$texto, $parto[$clave] ?? 0];
        }
        foreach ([['por_tipo', TipoParto::class], ['por_lugar', LugarParto::class], ['por_atendido', AtendidoPor::class]] as [$clave, $enum]) {
            foreach ($enum::cases() as $caso) {
                $filas[] = [$caso->etiqueta(), $parto[$clave][$caso->value] ?? 0];
            }
        }
        $filas[] = [];
        $filas[] = ['Puerperio', 'Cantidad'];
        foreach (self::ETIQUETAS_PUERPERIO as $clave => $texto) {
            $filas[] = [$texto, $datos['puerperio'][$clave] ?? 0];
        }
        $filas[] = [];
        $filas[] = ['Exámenes de la embarazada', 'Realizados', 'Alterados'];
        foreach (ExamenPrenatal::cases() as $examen) {
            $e = $datos['examenes'][$examen->value] ?? [];
            $filas[] = [$examen->etiqueta(), $e['realizados'] ?? 0, $e['alterados'] ?? 0];
        }
        $filas[] = [];
        $filas[] = ['Suplementos del menor de 5 años', 'Entregas'];
        foreach (self::nombresSuplementos($datos['suplementos'] ?? []) as $codigo => $nombre) {
            $filas[] = [$nombre, $datos['suplementos'][$codigo] ?? 0];
        }

        return $filas;
    }

    public const ETIQUETAS_PRENATAL = [
        'controles' => 'Controles prenatales',
        'nuevas' => 'Primeros controles (nuevas)',
        'nuevas_precoz' => 'Primeros controles antes del 5.º mes',
        'cuarto_control' => 'Embarazadas con 4.º control',
        'con_hierro' => 'Controles con entrega de sulfato ferroso',
        'alto_riesgo' => 'Embarazadas de alto riesgo controladas',
    ];

    public const ETIQUETAS_PARTO = [
        'partos' => 'Partos registrados',
        'complicados' => 'Partos con complicaciones',
        'nacidos_vivos' => 'Nacidos vivos',
        'nacidos_muertos' => 'Nacidos muertos',
        'bajo_peso' => 'Nacidos vivos con bajo peso (< 2500 g)',
        'apgar_bajo' => 'Nacidos vivos con Apgar < 7 a los 5 minutos',
    ];

    public const ETIQUETAS_PUERPERIO = [
        'controles' => 'Controles de puerperio',
        'primeros' => 'Primeros controles',
        'primeros_precoz' => 'Primeros controles en la primera semana',
        'lactancia_exclusiva' => 'Controles con lactancia materna exclusiva',
        'con_metodo' => 'Controles con método anticonceptivo elegido',
    ];

    /**
     * Nombres de los suplementos del esquema (y los códigos de las cifras que ya no estén).
     *
     * @param  array<string, int>  $cifras
     * @return array<string, string>
     */
    public static function nombresSuplementos(array $cifras = []): array
    {
        $nombres = EsquemaSuplemento::orderBy('orden')->pluck('nombre', 'suplemento')->all();

        return $nombres + array_combine(array_keys($cifras), array_keys($cifras));
    }

    public const GRUPOS_CRECIMIENTO = ['menor_1' => 'Menores de 1 año', 'de_1' => '1 año', 'de_2_a_4' => '2 a 4 años'];

    public const ETIQUETAS_NUTRICION = [
        'normal' => 'Normal',
        'desnutricion_moderada' => 'Desnutrición aguda moderada',
        'desnutricion_grave' => 'Desnutrición aguda grave',
        'sobrepeso' => 'Sobrepeso',
        'obesidad' => 'Obesidad',
        'sin_referencia' => 'Sin puntaje (tablas OMS no cargadas)',
    ];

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
