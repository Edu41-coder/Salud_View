<?php

namespace Tests\Unit;

use App\Support\MenuModulos;
use PHPUnit\Framework\TestCase;

class MenuModulosTest extends TestCase
{
    public function test_registra_las_entradas_de_los_modulos(): void
    {
        $menu = new MenuModulos;
        $menu->registrar('citas', 'Citas', 'Agenda y colas', 'citas.inicio');

        $this->assertSame(
            ['citas' => ['nombre' => 'Citas', 'descripcion' => 'Agenda y colas', 'ruta' => 'citas.inicio']],
            $menu->entradas(),
        );
    }
}
