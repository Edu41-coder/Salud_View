<?php

namespace Modulos\Citas\Tests\Unit;

use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Services\RepartoCanales;
use PHPUnit\Framework\TestCase;

class RepartoCanalesTest extends TestCase
{
    /**
     * Patrón como texto: O = en línea, P = presencial, R = prioridad.
     */
    private function patron(array $cuotas): string
    {
        $letras = ['online' => 'O', 'presencial' => 'P', 'prioridad' => 'R'];

        return implode('', array_map(
            fn (CanalCupo $c) => $letras[$c->value],
            (new RepartoCanales)->distribuir($cuotas),
        ));
    }

    public function test_intercala_los_canales_respetando_sus_cantidades(): void
    {
        $patron = $this->patron(['online' => 4, 'presencial' => 6, 'prioridad' => 2]);

        $this->assertSame('POPROPPOPROP', $patron);
        $this->assertSame(4, substr_count($patron, 'O'));
        $this->assertSame(6, substr_count($patron, 'P'));
        $this->assertSame(2, substr_count($patron, 'R'));
    }

    public function test_ignora_canales_sin_cupos(): void
    {
        $this->assertSame('PPP', $this->patron(['online' => 0, 'presencial' => 3, 'prioridad' => 0]));
        $this->assertSame('', $this->patron(['online' => 0, 'presencial' => 0, 'prioridad' => 0]));
    }
}
