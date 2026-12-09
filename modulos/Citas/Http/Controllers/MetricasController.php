<?php

namespace Modulos\Citas\Http\Controllers;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\Centro;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\Citas\Services\MetricasCitas;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Indicadores del piloto: el administrador del centro ve los suyos; el central, los de
 * cualquier centro (con lo que los centros sincronizaron). Se exportan a CSV para el informe.
 */
class MetricasController extends Controller
{
    public function __construct(private readonly MetricasCitas $metricas) {}

    public function index(Request $request): View
    {
        [$centro, $desde, $hasta] = $this->filtros($request);

        return view('citas::metricas.index', [
            'centro' => $centro,
            'centros' => $request->user()->tieneRol(Rol::AdminCentral) ? Centro::orderBy('nombre')->pluck('nombre', 'id')->all() : [],
            'desde' => $desde,
            'hasta' => $hasta,
            'datos' => $centro ? $this->metricas->calcular($centro->id, $desde, $hasta) : null,
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        [$centro, $desde, $hasta] = $this->filtros($request);
        abort_unless($centro, 404);

        $datos = $this->metricas->calcular($centro->id, $desde, $hasta);
        $columnas = [
            'fecha' => 'Fecha', 'emitidos' => 'Fichas emitidas', 'atendidos' => 'Atendidos', 'ausentes' => 'No se presentaron al llamado',
            'espera_media' => 'Espera media (min)', 'espera_mediana' => 'Espera mediana (min)', 'espera_p90' => 'Espera p90 (min)',
            'reservas' => 'Reservas anticipadas', 'inasistencias' => 'Inasistencias a reservas', 'tasa_inasistencia' => 'Inasistencia (%)',
            'encuestas' => 'Encuestas', 'satisfechos' => 'Satisfechos (%)',
        ];
        $nombre = 'metricas-'.$centro->codigo.'-'.$desde->toDateString().'-a-'.$hasta->toDateString().'.csv';

        return response()->streamDownload(function () use ($datos, $columnas) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\u{FEFF}"); // BOM: Excel reconoce los acentos
            // Punto y coma y coma decimal: la configuración regional de Bolivia en Excel.
            $fila = fn (array $valores) => fputcsv($salida, array_map(fn ($v) => is_float($v) ? str_replace('.', ',', (string) $v) : $v, $valores), ';');

            $fila(array_values($columnas));
            foreach ($datos['dias'] as $dia) {
                $fila(array_map(fn ($clave) => $dia[$clave], array_keys($columnas)));
            }
            $fila(array_map(fn ($clave) => $clave === 'fecha' ? 'Total' : $datos['total'][$clave], array_keys($columnas)));
            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /**
     * @return array{0: ?Centro, 1: CarbonImmutable, 2: CarbonImmutable}
     */
    private function filtros(Request $request): array
    {
        $this->authorize('citas.metricas');

        $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'centro' => ['nullable', 'uuid'],
        ]);

        $hasta = CarbonImmutable::parse($request->query('hasta', today()->toDateString()));
        $desde = CarbonImmutable::parse($request->query('desde', $hasta->subDays(29)->toDateString()));

        // Más de un año de una vez no aporta al informe y carga el servidor del centro.
        abort_if($desde->diffInDays($hasta) > 366, 422, 'El periodo no puede pasar de un año.');

        $usuario = $request->user();
        $centro = $usuario->tieneRol(Rol::AdminCentral)
            ? Centro::find($request->query('centro'))
            : $usuario->centro;

        return [$centro, $desde, $hasta];
    }
}
