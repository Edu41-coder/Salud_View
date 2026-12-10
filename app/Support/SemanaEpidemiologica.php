<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Semana epidemiológica: de domingo a sábado. La semana 1 de un año es la que tiene al
 * menos cuatro días de enero (la que contiene el 4 de enero), como en el SNIS y la OPS.
 * Un año tiene 52 o 53 semanas.
 */
final class SemanaEpidemiologica
{
    private function __construct(
        public readonly int $anio,
        public readonly int $numero,
        public readonly CarbonImmutable $inicio,
    ) {}

    public static function deFecha(CarbonInterface $fecha): self
    {
        $dia = CarbonImmutable::parse($fecha->toDateString());
        $anio = $dia->year;

        if ($dia->lt(self::inicioDelAnio($anio))) {
            $anio--;
        } elseif ($dia->gte(self::inicioDelAnio($anio + 1))) {
            $anio++;
        }

        $inicioAnio = self::inicioDelAnio($anio);
        $numero = intdiv((int) $inicioAnio->diffInDays($dia), 7) + 1;

        return new self($anio, $numero, $inicioAnio->addWeeks($numero - 1));
    }

    public static function de(int $anio, int $numero): self
    {
        if ($numero < 1 || $numero > self::semanasDelAnio($anio)) {
            throw new InvalidArgumentException("El año {$anio} no tiene la semana {$numero}.");
        }

        return new self($anio, $numero, self::inicioDelAnio($anio)->addWeeks($numero - 1));
    }

    /** «2026-49» → semana; null si el texto no es válido. */
    public static function desdeTexto(?string $texto): ?self
    {
        if (! is_string($texto) || ! preg_match('/^(\d{4})-(\d{1,2})$/', $texto, $m)) {
            return null;
        }

        try {
            return self::de((int) $m[1], (int) $m[2]);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public static function semanasDelAnio(int $anio): int
    {
        return intdiv((int) self::inicioDelAnio($anio)->diffInDays(self::inicioDelAnio($anio + 1)), 7);
    }

    public function fin(): CarbonImmutable
    {
        return $this->inicio->addDays(6);
    }

    public function anterior(): self
    {
        return self::deFecha($this->inicio->subDay());
    }

    public function siguiente(): self
    {
        return self::deFecha($this->inicio->addWeek());
    }

    public function clave(): string
    {
        return sprintf('%d-%02d', $this->anio, $this->numero);
    }

    public function etiqueta(): string
    {
        return sprintf('Semana %d de %d (%s al %s)', $this->numero, $this->anio, $this->inicio->format('d/m'), $this->fin()->format('d/m/Y'));
    }

    /** Domingo en que empieza la semana 1. */
    private static function inicioDelAnio(int $anio): CarbonImmutable
    {
        $cuatroDeEnero = CarbonImmutable::create($anio, 1, 4);

        return $cuatroDeEnero->subDays($cuatroDeEnero->dayOfWeek); // dayOfWeek: 0 = domingo
    }
}
