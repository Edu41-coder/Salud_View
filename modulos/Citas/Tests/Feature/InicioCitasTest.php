<?php

namespace Modulos\Citas\Tests\Feature;

use App\Enums\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InicioCitasTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_pagina_del_modulo_carga(): void
    {
        $this->actingAs($this->usuarioCon(Rol::AdminCentro))
            ->get(route('citas.inicio'))
            ->assertOk()
            ->assertSee('Módulo Citas')
            ->assertSee('Horarios de atención');
    }
}
