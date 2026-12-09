<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Personal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_admin_de_centro_crea_la_cuenta_de_un_medico(): void
    {
        $admin = $this->usuarioCon(Rol::AdminCentro);
        $medico = Personal::factory()->create(['centro_id' => $admin->centro_id]);

        $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Rosa Mamani',
            'usuario' => 'Dra.Mamani',
            'password' => 'clave2026',
            'password_confirmation' => 'clave2026',
            'roles' => ['medico'],
            'personal_id' => $medico->id,
            'activo' => 1,
        ])->assertRedirect(route('usuarios.index'));

        $cuenta = User::where('usuario', 'dra.mamani')->sole();
        $this->assertTrue($cuenta->hasRole('medico'));
        $this->assertSame($admin->centro_id, $cuenta->centro_id);
        $this->assertSame($cuenta->id, $medico->fresh()->user_id);
    }

    public function test_el_admin_de_centro_no_puede_crear_un_admin_central(): void
    {
        $admin = $this->usuarioCon(Rol::AdminCentro);

        $this->actingAs($admin)->post(route('usuarios.store'), [
            'name' => 'Intruso',
            'usuario' => 'intruso',
            'password' => 'clave2026',
            'password_confirmation' => 'clave2026',
            'roles' => ['admin_central'],
            'activo' => 1,
        ])->assertSessionHasErrors('roles.0');

        $this->assertFalse(User::where('usuario', 'intruso')->exists());
    }

    public function test_el_admin_de_centro_no_edita_cuentas_de_otro_centro(): void
    {
        $admin = $this->usuarioCon(Rol::AdminCentro);
        $ajena = $this->usuarioCon(Rol::Admision);

        $this->actingAs($admin)->get(route('usuarios.edit', $ajena))->assertForbidden();
    }

    public function test_nadie_desactiva_su_propia_cuenta(): void
    {
        $admin = $this->usuarioCon(Rol::AdminCentro);

        $this->actingAs($admin)->put(route('usuarios.update', $admin), [
            'name' => $admin->name,
            'usuario' => $admin->usuario,
            'roles' => ['admin_centro'],
            'activo' => 0,
        ])->assertSessionHasErrors('activo');

        $this->assertTrue($admin->fresh()->activo);
    }
}
