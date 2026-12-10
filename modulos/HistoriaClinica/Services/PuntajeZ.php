<?php

namespace Modulos\HistoriaClinica\Services;

use App\Enums\Sexo;
use Modulos\HistoriaClinica\Enums\IndicadorOms;
use Modulos\HistoriaClinica\Models\ReferenciaOms;

/**
 * Puntaje Z de los patrones de crecimiento infantil de la OMS con el método LMS:
 *
 *   Z = ((X / M)^L − 1) / (L · S)
 *
 * En los indicadores de peso, más allá de ±3 Z se usa la corrección que recomienda la OMS
 * (la distancia entre 2 y 3 DE como unidad). Sin las tablas importadas (salud:oms) no hay
 * puntaje: devuelve null.
 */
class PuntajeZ
{
    /** @var array<string, ?ReferenciaOms> */
    private array $cache = [];

    public function disponible(): bool
    {
        return ReferenciaOms::query()->exists();
    }

    /**
     * @param  float  $x  Edad en días (peso y talla para la edad) o longitud/estatura en cm
     */
    public function calcular(IndicadorOms $indicador, Sexo $sexo, float $x, float $valor): ?float
    {
        $x = $indicador === IndicadorOms::PesoEdad || $indicador === IndicadorOms::TallaEdad ? round($x) : round($x, 1);
        $clave = "{$indicador->value}|{$sexo->value}|{$x}";

        $ref = $this->cache[$clave] ??= ReferenciaOms::where(['indicador' => $indicador->value, 'sexo' => $sexo->value])
            ->where('x', $x)->first();

        if (! $ref || $valor <= 0) {
            return null;
        }

        return round(self::lms($valor, $ref->l, $ref->m, $ref->s, $indicador->dePeso()), 2);
    }

    public static function lms(float $valor, float $l, float $m, float $s, bool $corregir): float
    {
        $z = abs($l) < 1e-9 ? log($valor / $m) / $s : (($valor / $m) ** $l - 1) / ($l * $s);

        if (! $corregir || abs($z) <= 3) {
            return $z;
        }

        $de = fn (float $k) => self::valor($k, $l, $m, $s);

        return $z > 3
            ? 3 + ($valor - $de(3)) / ($de(3) - $de(2))
            : -3 + ($valor - $de(-3)) / ($de(-2) - $de(-3));
    }

    /** Valor de la medida que corresponde a un puntaje Z (inversa del LMS): curvas de la gráfica. */
    public static function valor(float $z, float $l, float $m, float $s): float
    {
        return abs($l) < 1e-9 ? $m * exp($s * $z) : $m * (1 + $l * $s * $z) ** (1 / $l);
    }

    /**
     * Curvas −3, −2, 0, +2 y +3 DE de un indicador por edad, una por mes, para la gráfica.
     *
     * @return list<array{0: int, 1: list<float>}> [mes, [valor en −3, −2, 0, +2, +3]]
     */
    public function curvas(IndicadorOms $indicador, Sexo $sexo, int $meses): array
    {
        $dias = [];
        for ($mes = 0; $mes <= $meses; $mes++) {
            $dias[(int) round($mes * 30.4375)] = $mes;
        }

        return ReferenciaOms::where(['indicador' => $indicador->value, 'sexo' => $sexo->value])
            ->whereIn('x', array_keys($dias))->orderBy('x')->get()
            ->map(fn (ReferenciaOms $r) => [$dias[(int) $r->x], array_map(
                fn (int $z) => round(self::valor($z, (float) $r->l, (float) $r->m, (float) $r->s), 2), [-3, -2, 0, 2, 3])])
            ->all();
    }

    /**
     * Clasificación del estado nutricional (OMS) para mostrar junto al puntaje.
     *
     * @return array{0: string, 1: string} [texto, nivel: normal|alerta|grave]
     */
    public static function clasificar(IndicadorOms $indicador, ?float $z): array
    {
        if ($z === null) {
            return ['Sin referencia', 'normal'];
        }

        return match ($indicador) {
            IndicadorOms::PesoLongitud, IndicadorOms::PesoEstatura => match (true) {
                $z < -3 => ['Desnutrición aguda grave', 'grave'],
                $z < -2 => ['Desnutrición aguda moderada', 'alerta'],
                $z > 3 => ['Obesidad', 'grave'],
                $z > 2 => ['Sobrepeso', 'alerta'],
                default => ['Normal', 'normal'],
            },
            IndicadorOms::TallaEdad => match (true) {
                $z < -3 => ['Talla baja severa', 'grave'],
                $z < -2 => ['Talla baja', 'alerta'],
                default => ['Normal', 'normal'],
            },
            IndicadorOms::PesoEdad => match (true) {
                $z < -3 => ['Bajo peso severo', 'grave'],
                $z < -2 => ['Bajo peso', 'alerta'],
                default => ['Normal', 'normal'],
            },
        };
    }
}
