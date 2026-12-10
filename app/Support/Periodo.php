<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Periodo de un reporte (desde, hasta) leído de la consulta. Sin fechas, el mes en curso.
 * Más de un año de una vez no aporta al informe y carga el servidor del centro.
 */
final class Periodo
{
    public const MAXIMO_DIAS = 366;

    private function __construct(
        public readonly CarbonImmutable $desde,
        public readonly CarbonImmutable $hasta,
    ) {}

    public static function desdeSolicitud(Request $request): self
    {
        $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);

        $desde = CarbonImmutable::parse($request->query('desde', today()->startOfMonth()->toDateString()));
        $hasta = CarbonImmutable::parse($request->query('hasta', $desde->endOfMonth()->toDateString()));

        abort_if($desde->diffInDays($hasta) > self::MAXIMO_DIAS, 422, 'El periodo no puede pasar de un año.');

        return new self($desde, $hasta);
    }

    public static function entre(string $desde, string $hasta): self
    {
        return new self(CarbonImmutable::parse($desde), CarbonImmutable::parse($hasta));
    }

    /** Días del periodo, contando el primero y el último. */
    public function dias(): int
    {
        return (int) $this->desde->diffInDays($this->hasta) + 1;
    }

    /** Para whereBetween sobre una columna de fecha y hora. */
    public function rango(): array
    {
        return [$this->desde->startOfDay(), $this->hasta->endOfDay()];
    }

    public function sufijo(): string
    {
        return $this->desde->toDateString().'-a-'.$this->hasta->toDateString();
    }

    public function etiqueta(): string
    {
        return $this->desde->format('d/m/Y').' al '.$this->hasta->format('d/m/Y');
    }
}
