<?php

namespace Modulos\Citas\Tests\Feature;

use Tests\TestCase;

class InicioCitasTest extends TestCase
{
    public function test_la_pagina_del_modulo_carga(): void
    {
        $this->get(route('citas.inicio'))
            ->assertOk()
            ->assertSee('Módulo Citas');
    }
}
