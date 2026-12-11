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
use Modulos\HistoriaClinica\Models\RecienNacido;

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
     * Programas de enfermería (Etapa 12): control prenatal y control de crecimiento del
     * menor de 5 años; parto, puerperio, exámenes de la embarazada y suplementos (Etapa 15).
     * Todas las cifras son mapas sumables (sirven tal cual al consolidado).
     *
     * @return array{prenatal: array<string, mixed>, crecimiento: array<string, mixed>, parto: array<string, mixed>, puerperio: array<string, int>, examenes: array<string, array<string, int>>, suplementos: array<string, int>}
     */
    public function programas(string $centroId, Periodo $periodo): array
    {
        $desde = $periodo->desde->toDateString();
        $hasta = $periodo->hasta->toDateString();

        $prenatales = DB::table('hcl_controles_prenatales as c')
            ->join('hcl_embarazos as e', 'e.id', '=', 'c.embarazo_id')
            ->join('pacientes as p', 'p.id', '=', 'e.paciente_id')
            ->where('c.centro_id', $centroId)
            ->whereBetween('c.fecha', [$desde, $hasta])
            ->get(['c.embarazo_id', 'c.fecha', 'c.numero', 'c.edad_gestacional', 'c.hierro', 'e.riesgo', 'p.fecha_nacimiento']);

        $nuevas = $prenatales->where('numero', 1);
        $precoz = (int) config('historia.prenatal_precoz_dias', 140);

        $prenatal = [
            'controles' => $prenatales->count(),
            'nuevas' => $nuevas->count(),
            'nuevas_precoz' => $nuevas->filter(fn (object $c) => $c->edad_gestacional < $precoz)->count(),
            'cuarto_control' => $prenatales->where('numero', 4)->count(),
            'con_hierro' => $prenatales->filter(fn (object $c) => (bool) $c->hierro)->count(),
            'alto_riesgo' => $prenatales->where('riesgo', 'alto')->unique('embarazo_id')->count(),
            'nuevas_por_edad' => $nuevas->countBy(fn (object $c) => GrupoEtario::para(
                CarbonImmutable::parse($c->fecha_nacimiento), CarbonImmutable::parse($c->fecha))->value)->all(),
        ];

        $controles = DB::table('hcl_controles_crecimiento')
            ->where('centro_id', $centroId)
            ->whereBetween('fecha', [$desde, $hasta])
            ->get(['id', 'paciente_id', 'fecha', 'edad_dias', 'z_peso_edad', 'z_talla_edad', 'z_peso_talla']);

        // Nuevo = primer control del niño en el año en este centro.
        $primeros = DB::table('hcl_controles_crecimiento')
            ->where('centro_id', $centroId)
            ->whereIn('paciente_id', $controles->pluck('paciente_id')->unique())
            ->whereBetween('fecha', [$periodo->desde->startOfYear()->toDateString(), $hasta])
            ->orderBy('fecha')->orderBy('created_at')->orderBy('id')
            ->get(['id', 'paciente_id', 'fecha'])
            ->groupBy(fn (object $c) => $c->paciente_id.'|'.substr((string) $c->fecha, 0, 4))
            ->map(fn (Collection $g) => $g->first()->id)
            ->flip();

        $porEdad = [];
        foreach ($controles as $c) {
            $grupo = match (true) {
                $c->edad_dias < 365 => 'menor_1',
                $c->edad_dias < 730 => 'de_1',
                default => 'de_2_a_4',
            };
            $tipo = isset($primeros[$c->id]) ? 'nuevos' : 'repetidos';
            $porEdad[$grupo][$tipo] = ($porEdad[$grupo][$tipo] ?? 0) + 1;
        }

        $menor = fn (?string $z, float $limite) => $z !== null && (float) $z < $limite;

        $partos = DB::table('hcl_partos')->where('centro_id', $centroId)
            ->whereBetween('fecha_hora', $periodo->rango())
            ->get(['id', 'tipo', 'lugar', 'atendido_por', 'complicado']);
        $nacidos = DB::table('hcl_recien_nacidos')->whereIn('parto_id', $partos->pluck('id'))
            ->get(['vivo', 'peso_gramos', 'apgar_5']);

        $puerperio = DB::table('hcl_controles_puerperio')->where('centro_id', $centroId)
            ->whereBetween('fecha', [$desde, $hasta])
            ->get(['numero', 'dias_posparto', 'lactancia_exclusiva', 'anticoncepcion']);
        $primeros = $puerperio->where('numero', 1);

        $examenes = [];
        foreach (DB::table('hcl_examenes_prenatales')->where('centro_id', $centroId)->whereBetween('fecha', [$desde, $hasta])
            ->selectRaw('tipo, COUNT(*) as n, SUM(alterado) as alterados')->groupBy('tipo')->get() as $e) {
            $examenes[$e->tipo] = ['realizados' => (int) $e->n, 'alterados' => (int) $e->alterados];
        }

        return [
            'prenatal' => $prenatal,
            'parto' => [
                'partos' => $partos->count(),
                'por_tipo' => $partos->countBy('tipo')->all(),
                'por_lugar' => $partos->countBy('lugar')->all(),
                'por_atendido' => $partos->countBy('atendido_por')->all(),
                'complicados' => $partos->filter(fn (object $p) => (bool) $p->complicado)->count(),
                'nacidos_vivos' => $nacidos->filter(fn (object $n) => (bool) $n->vivo)->count(),
                'nacidos_muertos' => $nacidos->reject(fn (object $n) => (bool) $n->vivo)->count(),
                'bajo_peso' => $nacidos->filter(fn (object $n) => (bool) $n->vivo && $n->peso_gramos !== null && $n->peso_gramos < RecienNacido::BAJO_PESO_GRAMOS)->count(),
                'apgar_bajo' => $nacidos->filter(fn (object $n) => (bool) $n->vivo && $n->apgar_5 !== null && $n->apgar_5 < 7)->count(),
            ],
            'puerperio' => [
                'controles' => $puerperio->count(),
                'primeros' => $primeros->count(),
                'primeros_precoz' => $primeros->filter(fn (object $c) => $c->dias_posparto <= (int) config('historia.puerperio_precoz_dias', 7))->count(),
                'lactancia_exclusiva' => $puerperio->filter(fn (object $c) => (bool) $c->lactancia_exclusiva)->count(),
                'con_metodo' => $puerperio->filter(fn (object $c) => $c->anticoncepcion !== null && $c->anticoncepcion !== 'ninguno')->count(),
            ],
            'examenes' => $examenes,
            'suplementos' => DB::table('hcl_suplementos')->where('centro_id', $centroId)->whereBetween('fecha', [$desde, $hasta])
                ->selectRaw('suplemento, COUNT(*) as n')->groupBy('suplemento')->pluck('n', 'suplemento')->map(fn ($n) => (int) $n)->all(),
            'crecimiento' => [
                'controles' => $controles->count(),
                'por_edad' => $porEdad,
                'peso_talla' => $controles->countBy(fn (object $c) => self::nutricion($c->z_peso_talla))->all(),
                'talla_baja' => $controles->filter(fn (object $c) => $menor($c->z_talla_edad, -2))->count(),
                'bajo_peso' => $controles->filter(fn (object $c) => $menor($c->z_peso_edad, -2))->count(),
            ],
        ];
    }

    /** Estado nutricional por peso para la talla (OMS), como clave de las cifras. */
    public static function nutricion(int|float|string|null $z): string
    {
        if ($z === null) {
            return 'sin_referencia';
        }
        $z = (float) $z;

        return match (true) {
            $z < -3 => 'desnutricion_grave',
            $z < -2 => 'desnutricion_moderada',
            $z > 3 => 'obesidad',
            $z > 2 => 'sobrepeso',
            default => 'normal',
        };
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
