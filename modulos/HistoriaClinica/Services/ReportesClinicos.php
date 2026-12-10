<?php

namespace Modulos\HistoriaClinica\Services;

use App\Enums\GrupoEtario;
use App\Enums\Sexo;
use App\Support\Periodo;
use App\Support\SemanaEpidemiologica;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;

/**
 * Reportes de la consulta externa para el SNIS (Etapa 10): producción, morbilidad y
 * vigilancia epidemiológica. Solo cuentan consultas cerradas; los borradores y los
 * descartados no cuentan. Devuelven cifras, nunca personas: no leen textos clínicos
 * (están cifrados) ni nombres de pacientes.
 *
 * Las cifras se cruzan por grupo de edad (a la fecha de la consulta) y sexo, como en
 * los formularios del SNIS.
 */
class ReportesClinicos
{
    /**
     * Consultas nuevas (primera del año en el centro) y repetidas.
     *
     * @return array{nuevas: array<string, array<string, int>>, repetidas: array<string, array<string, int>>, totales: array{nuevas: int, repetidas: int, total: int}, servicios: list<array{nombre: string, nuevas: int, repetidas: int}>, profesionales: list<array{nombre: string, nuevas: int, repetidas: int}>}
     */
    public function produccion(string $centroId, Periodo $periodo): array
    {
        $consultas = $this->consultas($centroId, $periodo->rango())
            ->leftJoin('servicios', 'servicios.id', '=', 'hcl_consultas.servicio_id')
            ->join('personal', 'personal.id', '=', 'hcl_consultas.personal_id')
            ->get([
                'hcl_consultas.atendida_en', 'hcl_consultas.primera_vez', 'pacientes.fecha_nacimiento', 'pacientes.sexo',
                'servicios.nombre as servicio', DB::raw("CONCAT(personal.nombres, ' ', personal.apellidos) as profesional"),
            ])
            ->map($this->clasificar(...));

        [$nuevas, $repetidas] = $consultas->partition(fn (object $c) => (bool) $c->primera_vez);

        $porColumna = fn (string $columna) => $consultas->groupBy(fn (object $c) => $c->{$columna} ?? 'Sin servicio')
            ->map(fn (Collection $grupo, string $nombre) => [
                'nombre' => $nombre,
                'nuevas' => $grupo->filter(fn (object $c) => (bool) $c->primera_vez)->count(),
                'repetidas' => $grupo->reject(fn (object $c) => (bool) $c->primera_vez)->count(),
            ])
            ->sortBy('nombre')->values()->all();

        return [
            'nuevas' => $this->matriz($nuevas),
            'repetidas' => $this->matriz($repetidas),
            'totales' => ['nuevas' => $nuevas->count(), 'repetidas' => $repetidas->count(), 'total' => $consultas->count()],
            'servicios' => $porColumna('servicio'),
            'profesionales' => $porColumna('profesional'),
        ];
    }

    /**
     * Casos por diagnóstico CIE-10, de más a menos frecuente. Por defecto solo el
     * diagnóstico principal de cada consulta; con $todos, también los secundarios.
     *
     * @return list<array{codigo: string, descripcion: string, matriz: array<string, array<string, int>>, F: int, M: int, total: int}>
     */
    public function morbilidad(string $centroId, Periodo $periodo, bool $todos = false): array
    {
        $diagnosticos = $this->consultas($centroId, $periodo->rango())
            ->join('hcl_diagnosticos', 'hcl_diagnosticos.consulta_id', '=', 'hcl_consultas.id')
            ->join('hcl_cie10', 'hcl_cie10.codigo', '=', 'hcl_diagnosticos.cie10_codigo')
            ->when(! $todos, fn (Builder $q) => $q->where('hcl_diagnosticos.principal', true))
            ->get(['hcl_consultas.atendida_en', 'pacientes.fecha_nacimiento', 'pacientes.sexo', 'hcl_diagnosticos.cie10_codigo as codigo', 'hcl_cie10.descripcion'])
            ->map($this->clasificar(...));

        return $diagnosticos->groupBy('codigo')
            ->map(fn (Collection $casos, string $codigo) => [
                'codigo' => $codigo,
                'descripcion' => $casos->first()->descripcion,
                'matriz' => $this->matriz($casos),
                'F' => $casos->where('sexo', Sexo::Femenino->value)->count(),
                'M' => $casos->where('sexo', Sexo::Masculino->value)->count(),
                'total' => $casos->count(),
            ])
            ->sortBy([['total', 'desc'], ['codigo', 'asc']])
            ->values()->all();
    }

    /**
     * Casos de los eventos de vigilancia (config historia.vigilancia) en una semana
     * epidemiológica. Cuenta presuntivos y definitivos; una consulta con dos códigos del
     * mismo evento cuenta una vez.
     *
     * @return list<array{evento: string, codigos: string, matriz: array<string, array<string, int>>, F: int, M: int, total: int}>
     */
    public function vigilancia(string $centroId, SemanaEpidemiologica $semana): array
    {
        $diagnosticos = $this->consultas($centroId, [$semana->inicio->startOfDay(), $semana->fin()->endOfDay()])
            ->join('hcl_diagnosticos', 'hcl_diagnosticos.consulta_id', '=', 'hcl_consultas.id')
            ->get(['hcl_consultas.id', 'hcl_consultas.atendida_en', 'pacientes.fecha_nacimiento', 'pacientes.sexo', 'hcl_diagnosticos.cie10_codigo as codigo'])
            ->map($this->clasificar(...));

        $filas = [];
        foreach (config('historia.vigilancia', []) as $evento => $patrones) {
            $casos = $diagnosticos
                ->filter(fn (object $d) => self::coincide($d->codigo, $patrones))
                ->unique('id');

            $filas[] = [
                'evento' => $evento,
                'codigos' => implode(', ', $patrones),
                'matriz' => $this->matriz($casos),
                'F' => $casos->where('sexo', Sexo::Femenino->value)->count(),
                'M' => $casos->where('sexo', Sexo::Masculino->value)->count(),
                'total' => $casos->count(),
            ];
        }

        return $filas;
    }

    /**
     * Cifras sumables entre centros para el consolidado municipal (Etapa 11): los mismos
     * reportes, con las listas convertidas en mapas por clave. Sin nombres de profesionales.
     *
     * @return array<string, mixed>
     */
    public function cifrasProduccion(string $centroId, Periodo $periodo): array
    {
        $datos = $this->produccion($centroId, $periodo);

        return [
            'nuevas' => $datos['nuevas'],
            'repetidas' => $datos['repetidas'],
            'totales' => $datos['totales'],
            'servicios' => collect($datos['servicios'])->mapWithKeys(fn (array $s) => [$s['nombre'] => ['nuevas' => $s['nuevas'], 'repetidas' => $s['repetidas']]])->all(),
        ];
    }

    /** @return array{causas: array<string, array<string, mixed>>} */
    public function cifrasMorbilidad(string $centroId, Periodo $periodo): array
    {
        return ['causas' => collect($this->morbilidad($centroId, $periodo))->keyBy('codigo')->map(fn (array $c) => array_diff_key($c, ['codigo' => true]))->all()];
    }

    /** @return array{eventos: array<string, array<string, mixed>>} */
    public function cifrasVigilancia(string $centroId, Periodo $periodo): array
    {
        $semana = SemanaEpidemiologica::deFecha($periodo->desde);

        return ['eventos' => collect($this->vigilancia($centroId, $semana))->keyBy('evento')->map(fn (array $e) => array_diff_key($e, ['evento' => true]))->all()];
    }

    /**
     * ¿El código CIE-10 entra en alguno de los patrones? «A00-A09» compara la categoría
     * de tres caracteres; «B57» o «U07.1» toman el código y sus subcategorías.
     *
     * @param  list<string>  $patrones
     */
    public static function coincide(string $codigo, array $patrones): bool
    {
        $codigo = strtoupper($codigo);
        $categoria = substr($codigo, 0, 3);

        foreach ($patrones as $patron) {
            $patron = strtoupper(trim($patron));

            if (str_contains($patron, '-')) {
                [$desde, $hasta] = array_map('trim', explode('-', $patron, 2));
                if (strcmp($categoria, substr($desde, 0, 3)) >= 0 && strcmp($categoria, substr($hasta, 0, 3)) <= 0) {
                    return true;
                }
            } elseif ($codigo === $patron || str_starts_with($codigo, rtrim($patron, '.').'.') || ($categoria === $patron)) {
                return true;
            }
        }

        return false;
    }

    /** Consultas cerradas del centro en el rango, con su paciente (solo edad y sexo). */
    private function consultas(string $centroId, array $rango): Builder
    {
        return DB::table('hcl_consultas')
            ->join('pacientes', 'pacientes.id', '=', 'hcl_consultas.paciente_id')
            ->where('hcl_consultas.centro_id', $centroId)
            ->where('hcl_consultas.estado', EstadoConsulta::Cerrada->value)
            ->whereNull('hcl_consultas.deleted_at')
            ->whereBetween('hcl_consultas.atendida_en', $rango);
    }

    private function clasificar(object $fila): object
    {
        $fila->grupo = GrupoEtario::para(CarbonImmutable::parse($fila->fecha_nacimiento), CarbonImmutable::parse($fila->atendida_en))->value;

        return $fila;
    }

    /**
     * Cuenta por grupo de edad y sexo, con todos los grupos aunque estén en cero.
     *
     * @param  Collection<int, object>  $filas
     * @return array<string, array<string, int>> grupo => [F => n, M => n]
     */
    private function matriz(Collection $filas): array
    {
        $matriz = [];
        foreach (GrupoEtario::cases() as $grupo) {
            foreach (Sexo::cases() as $sexo) {
                $matriz[$grupo->value][$sexo->value] = 0;
            }
        }

        foreach ($filas as $fila) {
            if (isset($matriz[$fila->grupo][$fila->sexo])) {
                $matriz[$fila->grupo][$fila->sexo]++;
            }
        }

        return $matriz;
    }
}
