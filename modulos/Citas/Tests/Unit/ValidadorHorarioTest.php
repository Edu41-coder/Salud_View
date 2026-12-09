<?php

namespace Modulos\Citas\Tests\Unit;

use Modulos\Citas\Services\ValidadorHorario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ValidadorHorarioTest extends TestCase
{
    #[DataProvider('casos')]
    public function test_calcula_la_capacidad(string $inicio, string $fin, int $duracion, int $esperado): void
    {
        $this->assertSame($esperado, (new ValidadorHorario)->capacidad($inicio, $fin, $duracion));
    }

    public static function casos(): array
    {
        return [
            'mañana de 4 h cada 20 min' => ['08:00', '12:00', 20, 12],
            'sobran minutos' => ['08:00', '09:00', 25, 2],
            'fin antes que inicio' => ['12:00', '08:00', 20, 0],
            'duración cero' => ['08:00', '12:00', 0, 0],
        ];
    }
}
