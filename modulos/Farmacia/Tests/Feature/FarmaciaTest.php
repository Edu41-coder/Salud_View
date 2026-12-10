<?php

namespace Modulos\Farmacia\Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use App\Support\Diagnostico;
use App\Support\Salud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Modulos\Farmacia\database\seeders\MedicamentosSeeder;
use Modulos\Farmacia\Enums\EstadoReceta;
use Modulos\Farmacia\Enums\OrigenReceta;
use Modulos\Farmacia\Enums\TipoMovimiento;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Models\Medicamento;
use Modulos\Farmacia\Models\Movimiento;
use Modulos\Farmacia\Models\Receta;
use Modulos\HistoriaClinica\database\seeders\Cie10Seeder;
use Modulos\HistoriaClinica\Models\Consulta;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Etapa 9: farmacia. Ingresos por lote, entrega FEFO sin tocar lotes vencidos, entregas
 * parciales, recetas que llegan de la historia clínica, ajustes, alertas y acceso.
 */
class FarmaciaTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $farmacia;

    private Paciente $paciente;

    private Medicamento $paracetamol;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MedicamentosSeeder::class);
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        $this->farmacia = $this->usuarioCon(Rol::Farmacia, $this->centro);
        $this->paciente = Paciente::factory()->create(['centro_registro_id' => $this->centro->id]);
        $this->paracetamol = Medicamento::where(['nombre_generico' => 'Paracetamol', 'concentracion' => '500 mg'])->sole();
    }

    public function test_ingreso_y_entrega_del_lote_que_vence_primero_sin_tocar_los_vencidos(): void
    {
        $this->actingAs($this->farmacia)->post(route('farmacia.ingresos.store'), [
            'documento' => 'Nota de remisión CEASS 77',
            'filas' => [
                ['medicamento_id' => $this->paracetamol->id, 'numero' => 'b-largo', 'vencimiento' => today()->addYear()->toDateString(), 'cantidad' => 100],
                ['medicamento_id' => $this->paracetamol->id, 'numero' => 'A-CORTO', 'vencimiento' => today()->addMonths(2)->toDateString(), 'cantidad' => 5],
                ['medicamento_id' => '', 'numero' => '', 'vencimiento' => '', 'cantidad' => ''], // fila vacía
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('farmacia.existencias.index'));

        $vencido = Lote::create(['centro_id' => $this->centro->id, 'medicamento_id' => $this->paracetamol->id, 'numero' => 'VIEJO', 'vencimiento' => today()->subDay(), 'cantidad' => 50]);
        $receta = $this->recetaEnPapel(8);

        $this->post(route('farmacia.recetas.dispensar', $receta), ['entregas' => [$receta->items->first()->id => ['cantidad' => 8]]])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Lote::where('numero', 'A-CORTO')->value('cantidad'));
        $this->assertSame(97, Lote::where('numero', 'B-LARGO')->value('cantidad'));
        $this->assertSame(50, $vencido->fresh()->cantidad);
        $this->assertSame(EstadoReceta::Completa, $receta->fresh()->estado);

        $salidas = Movimiento::where('tipo', TipoMovimiento::Dispensacion)->orderBy('cantidad')->get();
        $this->assertSame([-5, -3], $salidas->pluck('cantidad')->all());
        $this->assertTrue($salidas->every(fn (Movimiento $m) => $m->user_id === $this->farmacia->id && $m->receta_item_id !== null));

        // Un lote vencido nunca se ingresa.
        $this->post(route('farmacia.ingresos.store'), ['documento' => 'x', 'filas' => [
            ['medicamento_id' => $this->paracetamol->id, 'numero' => 'Z', 'vencimiento' => today()->subDay()->toDateString(), 'cantidad' => 1],
        ]])->assertSessionHasErrors('filas.0.vencimiento');

        $this->get(route('farmacia.existencias.kardex', $this->paracetamol))->assertOk()->assertSee('Nota de remisión CEASS 77')->assertSee('Entrega a paciente');
        $this->get(route('farmacia.existencias.index'))->assertOk()->assertSee('Paracetamol 500 mg comprimido');
    }

    public function test_entrega_parcial_sin_stock_suficiente_y_cierre(): void
    {
        $this->ingresar($this->paracetamol, 'L1', 6);
        $receta = $this->recetaEnPapel(10);
        $item = $receta->items->first();
        $this->actingAs($this->farmacia);

        // Más de lo que hay: no se entrega nada.
        $this->post(route('farmacia.recetas.dispensar', $receta), ['entregas' => [$item->id => ['cantidad' => 10]]])
            ->assertSessionHasErrors('entregas');
        $this->assertSame(6, Lote::sole()->cantidad);
        $this->assertSame(0, DB::table('far_dispensaciones')->count());

        $this->post(route('farmacia.recetas.dispensar', $receta), ['entregas' => [$item->id => ['cantidad' => 6]]])->assertSessionHasNoErrors();
        $this->assertSame(EstadoReceta::Parcial, $receta->fresh()->estado);
        $this->assertSame(6, $item->fresh()->cantidad_entregada);

        // Más de lo que falta según la receta.
        $this->ingresar($this->paracetamol, 'L2', 50);
        $this->post(route('farmacia.recetas.dispensar', $receta), ['entregas' => [$item->id => ['cantidad' => 5]]])
            ->assertSessionHasErrors("entregas.{$item->id}.cantidad");

        $this->post(route('farmacia.recetas.cerrar', $receta))->assertRedirect(route('farmacia.recetas.index'));
        $this->assertSame(EstadoReceta::Cerrada, $receta->fresh()->estado);
        $this->post(route('farmacia.recetas.dispensar', $receta), ['entregas' => [$item->id => ['cantidad' => 4]]])
            ->assertSessionHasErrors('receta');
    }

    public function test_la_receta_cerrada_en_la_historia_clinica_llega_a_la_farmacia(): void
    {
        $this->seed(Cie10Seeder::class);
        $medico = $this->usuarioCon(Rol::Medico, $this->centro);
        Personal::factory()->create(['centro_id' => $this->centro->id, 'user_id' => $medico->id]);

        $this->actingAs($medico)->post(route('historia.consultas.store', $this->paciente));
        $consulta = Consulta::sole();
        $this->put(route('historia.consultas.update', $consulta), [
            'accion' => 'cerrar', 'motivo' => 'Fiebre', 'diagnosticos' => [['codigo' => 'R50.9', 'tipo' => 'presuntivo']],
            'prescripciones' => [
                ['medicamento' => 'Paracetamol 500 mg comprimidos', 'cantidad' => 9, 'indicaciones' => '1 cada 8 horas'],
                ['medicamento' => 'Jarabe casero de miel', 'cantidad' => null, 'indicaciones' => null],
            ],
        ])->assertSessionHasNoErrors();

        $receta = Receta::with('items')->sole();
        $this->assertSame(OrigenReceta::Historia, $receta->origen);
        $this->assertSame(EstadoReceta::Pendiente, $receta->estado);
        $this->assertSame($this->paciente->id, $receta->paciente_id);
        $this->assertSame($this->paracetamol->id, $receta->items[0]->medicamento_id); // sugerido por el nombre
        $this->assertSame(9, $receta->items[0]->cantidad_prescrita);
        $this->assertNull($receta->items[1]->medicamento_id);                          // sin equivalente: lo elige farmacia
        $this->assertStringNotContainsString('cada 8 horas', DB::table('far_receta_items')->where('orden', 1)->value('indicaciones'));

        $this->ingresar($this->paracetamol, 'L1', 30);
        $this->actingAs($this->farmacia)->get(route('farmacia.recetas.index'))->assertOk()->assertSee($this->paciente->nombre_completo);
        $this->get(route('farmacia.recetas.show', $receta))->assertOk()->assertSee('1 cada 8 horas')->assertSee('Confirma a qué medicamento');

        $this->post(route('farmacia.recetas.dispensar', $receta), ['entregas' => [$receta->items[0]->id => ['cantidad' => 9]]])->assertSessionHasNoErrors();
        $this->assertSame(EstadoReceta::Parcial, $receta->fresh()->estado); // falta el jarabe
    }

    public function test_ajuste_por_inventario_baja_y_kardex_inmutable(): void
    {
        $lote = $this->ingresar($this->paracetamol, 'L1', 40);
        $this->actingAs($this->farmacia);

        $this->post(route('farmacia.lotes.ajustar', $lote), ['tipo' => 'ajuste', 'cantidad' => 37, 'motivo' => 'Inventario mensual'])->assertSessionHasNoErrors();
        $this->assertSame(37, $lote->fresh()->cantidad);

        $this->post(route('farmacia.lotes.ajustar', $lote), ['tipo' => 'baja', 'cantidad' => 99, 'motivo' => 'Dañado'])->assertSessionHasErrors('cantidad');
        $this->post(route('farmacia.lotes.ajustar', $lote), ['tipo' => 'baja', 'cantidad' => 7, 'motivo' => 'Dañado por humedad'])->assertSessionHasNoErrors();
        $this->assertSame(30, $lote->fresh()->cantidad);

        $this->assertSame([40, -3, -7], Movimiento::orderBy('created_at')->orderBy('saldo_lote', 'desc')->pluck('cantidad')->all());
        $this->assertSame(30, Movimiento::where('tipo', TipoMovimiento::Baja)->value('saldo_lote'));

        $this->expectException(LogicException::class);
        Movimiento::first()->update(['cantidad' => 1]);
    }

    public function test_alertas_de_minimo_vencimiento_y_vencidos(): void
    {
        $this->paracetamol->update(['stock_minimo' => 100]);
        $this->ingresar($this->paracetamol, 'POCO', 20);
        $amoxicilina = Medicamento::where(['nombre_generico' => 'Amoxicilina', 'concentracion' => '500 mg'])->sole();
        $this->ingresar($amoxicilina, 'PRONTO', 30, today()->addDays(20)->toDateString());
        Lote::create(['centro_id' => $this->centro->id, 'medicamento_id' => $amoxicilina->id, 'numero' => 'YA-VENCIO', 'vencimiento' => today()->subWeek(), 'cantidad' => 4]);

        $this->actingAs($this->farmacia)->get(route('farmacia.inicio'))->assertOk()
            ->assertSee('Bajo el stock mínimo (1)')->assertSee('Por vencer en 90 días (1)')->assertSee('PRONTO')
            ->assertSee('Vencidos, por dar de baja (1)')->assertSee('YA-VENCIO');

        $fila = collect(app(Diagnostico::class)->revisar())->firstWhere('nombre', 'Farmacia: lotes vencidos');
        $this->assertSame(Diagnostico::AVISO, $fila['estado']);
    }

    public function test_solo_farmacia_y_el_administrador_del_centro_operan(): void
    {
        foreach ([Rol::Admision, Rol::Medico, Rol::Pantalla] as $rol) {
            $this->actingAs($this->usuarioCon($rol, $this->centro))->get(route('farmacia.inicio'))->assertForbidden();
        }

        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->centro))->get(route('farmacia.inicio'))->assertOk();
        $this->actingAs($this->farmacia)->get(route('inicio'))->assertSee(route('farmacia.inicio'));

        // Receta y lote de otro centro: no existen para este.
        $otro = Centro::factory()->create();
        $ajena = Receta::create(['centro_id' => $otro->id, 'paciente_id' => $this->paciente->id, 'origen' => OrigenReceta::Papel, 'prescriptor_nombre' => 'X', 'emitida_en' => now(), 'estado' => EstadoReceta::Pendiente]);
        $loteAjeno = Lote::create(['centro_id' => $otro->id, 'medicamento_id' => $this->paracetamol->id, 'numero' => 'X', 'vencimiento' => today()->addYear(), 'cantidad' => 5]);
        $this->get(route('farmacia.recetas.show', $ajena))->assertNotFound();
        $this->post(route('farmacia.lotes.ajustar', $loteAjeno), ['tipo' => 'baja', 'cantidad' => 1, 'motivo' => 'x'])->assertNotFound();
    }

    public function test_catalogo_e_importacion_de_la_liname(): void
    {
        $this->actingAs($this->farmacia)->post(route('farmacia.medicamentos.store'), [
            'nombre_generico' => 'Paracetamol', 'concentracion' => '500 mg', 'forma_farmaceutica' => 'comprimido', 'unidad' => 'comprimido', 'stock_minimo' => 0, 'activo' => 1,
        ])->assertSessionHasErrors('nombre_generico'); // repetido

        $archivo = tempnam(sys_get_temp_dir(), 'lin');
        file_put_contents($archivo, mb_convert_encoding(
            "Código;Nombre genérico;Concentración;Forma;Unidad\nN0201;Paracetamol;500 mg;comprimido;comprimido\nJ0101;Ácido nalidíxico;500 mg;comprimido;comprimido\n",
            'Windows-1252', 'UTF-8'));

        try {
            $this->artisan('salud:liname', ['archivo' => $archivo])->assertSuccessful();
        } finally {
            unlink($archivo);
        }

        $this->assertSame('N0201', $this->paracetamol->fresh()->codigo_liname);         // actualizado, no duplicado
        $this->assertTrue(Medicamento::where('codigo_liname', 'J0101')->where('nombre_generico', 'Ácido nalidíxico')->exists());
        $this->assertSame(1, Medicamento::where(['nombre_generico' => 'Paracetamol', 'concentracion' => '500 mg'])->count());
        $this->assertTrue(Medicamento::where('nombre_generico', 'Metformina')->exists());   // nunca borra
    }

    public function test_las_instalaciones_en_uso_reciben_el_rol_farmacia(): void
    {
        Role::where('name', Rol::Farmacia->value)->delete();

        (require database_path('migrations/2026_12_09_000012_crear_roles_nuevos.php'))->up();

        $this->assertTrue(Role::where('name', Rol::Farmacia->value)->exists());
    }

    private function ingresar(Medicamento $medicamento, string $lote, int $cantidad, ?string $vence = null): Lote
    {
        $this->actingAs($this->farmacia)->post(route('farmacia.ingresos.store'), ['documento' => 'Ingreso de prueba', 'filas' => [
            ['medicamento_id' => $medicamento->id, 'numero' => $lote, 'vencimiento' => $vence ?? today()->addYear()->toDateString(), 'cantidad' => $cantidad],
        ]])->assertSessionHasNoErrors();

        return Lote::where('numero', $lote)->sole();
    }

    private function recetaEnPapel(int $cantidad): Receta
    {
        $this->actingAs($this->farmacia)->post(route('farmacia.recetas.store'), [
            'paciente_id' => $this->paciente->id,
            'prescriptor' => 'Dra. Ana Rojas (Hospital del Norte)',
            'items' => [['medicamento_id' => $this->paracetamol->id, 'cantidad' => $cantidad, 'indicaciones' => '1 cada 8 horas']],
        ])->assertSessionHasNoErrors();

        return Receta::with('items')->latest('created_at')->firstOrFail();
    }
}
