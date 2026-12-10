<?php

namespace Modulos\Farmacia\Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Periodo;
use App\Support\Salud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modulos\Farmacia\database\seeders\MedicamentosSeeder;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Models\Medicamento;
use Modulos\Farmacia\Models\Receta;
use Modulos\Farmacia\Services\Dispensador;
use Modulos\Farmacia\Services\Inventario;
use Modulos\Farmacia\Services\ReporteMovimiento;
use Tests\TestCase;

/**
 * Etapa 10: movimiento mensual de medicamentos, sacado del kárdex, y demanda insatisfecha.
 */
class ReporteMovimientoTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $farmacia;

    private Medicamento $paracetamol;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MedicamentosSeeder::class);
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        $this->farmacia = $this->usuarioCon(Rol::Farmacia, $this->centro);
        $this->paracetamol = Medicamento::where(['nombre_generico' => 'Paracetamol', 'concentracion' => '500 mg'])->sole();
    }

    public function test_saldos_del_periodo_salen_del_kardex(): void
    {
        $inventario = app(Inventario::class);

        // Octubre: ingreso de 100 (saldo inicial de noviembre).
        $this->travelTo('2026-10-15 09:00');
        $inventario->ingresar($this->centro->id, 'Nota 1', [['medicamento_id' => $this->paracetamol->id, 'numero' => 'L1', 'vencimiento' => '2028-01-01', 'cantidad' => 100]], $this->farmacia);

        // Noviembre: ingreso de 50, entrega de 30, ajuste −2 y baja de 8.
        $this->travelTo('2026-11-05 09:00');
        $inventario->ingresar($this->centro->id, 'Nota 2', [['medicamento_id' => $this->paracetamol->id, 'numero' => 'L2', 'vencimiento' => '2028-06-01', 'cantidad' => 50]], $this->farmacia);
        $receta = $this->receta(40);
        app(Dispensador::class)->dispensar($receta, [$receta->items->first()->id => ['cantidad' => 30]], $this->farmacia);
        $lote = Lote::where('numero', 'L2')->sole();
        $inventario->ajustar($lote, $lote->fresh()->cantidad - 2, 'Conteo', $this->farmacia);
        $inventario->darDeBaja($lote->fresh(), 8, 'Frascos rotos', $this->farmacia);
        app(Dispensador::class)->cerrar($receta->fresh());

        // Diciembre: no entra en noviembre.
        $this->travelTo('2026-12-02 09:00');
        $inventario->ingresar($this->centro->id, 'Nota 3', [['medicamento_id' => $this->paracetamol->id, 'numero' => 'L3', 'vencimiento' => '2028-06-01', 'cantidad' => 500]], $this->farmacia);

        $datos = app(ReporteMovimiento::class)->calcular($this->centro->id, Periodo::entre('2026-11-01', '2026-11-30'));

        $fila = collect($datos['medicamentos'])->firstWhere('medicamento', $this->paracetamol->nombre);
        $this->assertSame(
            ['inicial' => 100, 'ingresos' => 50, 'entregas' => 30, 'ajustes' => -2, 'bajas' => 8, 'final' => 110],
            array_intersect_key($fila, array_flip(['inicial', 'ingresos', 'entregas', 'ajustes', 'bajas', 'final'])),
        );
        $this->assertSame(30.0, $fila['cpm']);
        $this->assertSame(3.7, $fila['meses_existencia']);
        $this->assertCount(1, $datos['medicamentos']);

        // El saldo final cuadra con el kárdex.
        $this->assertSame(110, (int) DB::table('far_movimientos')->where('created_at', '<', '2026-12-01')->sum('cantidad'));

        $this->assertSame(1, $datos['recetas']['total']);
        $this->assertSame([['medicamento' => $this->paracetamol->nombre, 'no_entregado' => 10, 'pendiente' => 0]], $datos['insatisfecha']);

        $this->actingAs($this->farmacia)->get(route('farmacia.reporte', ['desde' => '2026-11-01', 'hasta' => '2026-11-30']))
            ->assertOk()->assertSee($this->paracetamol->nombre)->assertSee('Demanda insatisfecha');

        $csv = $this->get(route('farmacia.reporte', ['desde' => '2026-11-01', 'hasta' => '2026-11-30', 'formato' => 'csv']))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString(';100;50;30;-2;8;110;30;3,7', $csv);
    }

    public function test_solo_farmacia_y_administrador_del_centro(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Admision, $this->centro))->get(route('farmacia.reporte'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->centro))->get(route('farmacia.reporte'))->assertOk();
        $this->get(route('reportes.index'))->assertOk()->assertSee('Movimiento de medicamentos');
    }

    private function receta(int $cantidad): Receta
    {
        $paciente = Paciente::factory()->create(['centro_registro_id' => $this->centro->id]);
        $this->actingAs($this->farmacia)->post(route('farmacia.recetas.store'), [
            'paciente_id' => $paciente->id,
            'prescriptor' => 'Dr. Prueba',
            'items' => [['medicamento_id' => $this->paracetamol->id, 'cantidad' => $cantidad]],
        ])->assertSessionHasNoErrors();

        return Receta::with('items')->latest('created_at')->firstOrFail();
    }
}
