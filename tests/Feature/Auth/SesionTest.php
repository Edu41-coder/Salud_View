<?php

namespace Tests\Feature\Auth;

use App\Enums\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SesionTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invitado_es_enviado_a_ingresar(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_ingresa_con_usuario_y_contrasena(): void
    {
        $usuario = $this->usuarioCon(Rol::Admision);

        $this->post('/ingresar', ['usuario' => $usuario->usuario, 'password' => 'password'])
            ->assertRedirect(route('inicio'));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_rechaza_una_contrasena_incorrecta(): void
    {
        $usuario = $this->usuarioCon(Rol::Admision);

        $this->from('/ingresar')
            ->post('/ingresar', ['usuario' => $usuario->usuario, 'password' => 'otra-clave'])
            ->assertRedirect('/ingresar')
            ->assertSessionHasErrors(['usuario' => 'Usuario o contraseña incorrectos.']);

        $this->assertGuest();
    }

    public function test_una_cuenta_inactiva_no_puede_ingresar(): void
    {
        $usuario = $this->usuarioCon(Rol::Admision);
        $usuario->update(['activo' => false]);

        $this->post('/ingresar', ['usuario' => $usuario->usuario, 'password' => 'password'])
            ->assertSessionHasErrors('usuario');

        $this->assertGuest();
    }

    public function test_una_cuenta_desactivada_durante_la_sesion_es_expulsada(): void
    {
        $usuario = $this->usuarioCon(Rol::AdminCentro);
        $this->actingAs($usuario);
        $usuario->update(['activo' => false]);

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_bloquea_tras_cinco_intentos_fallidos(): void
    {
        $usuario = $this->usuarioCon(Rol::Admision);

        foreach (range(1, 5) as $intento) {
            $this->post('/ingresar', ['usuario' => $usuario->usuario, 'password' => 'mala']);
        }

        $this->post('/ingresar', ['usuario' => $usuario->usuario, 'password' => 'password'])
            ->assertSessionHasErrors('usuario');

        $this->assertGuest();
    }

    public function test_cierra_la_sesion(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Admision))
            ->post('/salir')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
