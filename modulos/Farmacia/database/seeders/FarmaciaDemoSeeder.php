<?php

namespace Modulos\Farmacia\database\seeders;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Salud;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Seeder;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Models\Medicamento;
use Modulos\Farmacia\Services\Inventario;
use Modulos\Farmacia\Services\RecepcionRecetas;

/**
 * Farmacia de demostración: cuenta «farmacia», existencias (con un lote por vencer, uno
 * vencido y un medicamento bajo el mínimo) y dos recetas en papel por entregar. Solo desarrollo.
 */
class FarmaciaDemoSeeder extends Seeder
{
    public function run(Inventario $inventario, RecepcionRecetas $recepcion): void
    {
        if (! Medicamento::query()->exists()) {
            $this->call(MedicamentosSeeder::class);
        }

        $centro = Centro::where('codigo', Salud::centro() ?? 'CS-001')->first();
        if (! $centro || Lote::query()->exists()) {
            return;
        }

        $cuenta = User::firstOrCreate(
            ['usuario' => 'farmacia'],
            ['name' => 'Farmacia del Centro', 'centro_id' => $centro->id, 'password' => DemoSeeder::CLAVE_DEMO, 'activo' => true],
        );
        $cuenta->syncRoles([Rol::Farmacia->value]);

        $medicamento = fn (string $nombre, string $concentracion) => Medicamento::where(['nombre_generico' => $nombre, 'concentracion' => $concentracion])->firstOrFail();

        $filas = [];
        foreach ([
            ['Paracetamol', '500 mg', 'PA2611', 14, 600, 200], ['Paracetamol', '500 mg', 'PA2702', 20, 1000, 0],
            ['Amoxicilina', '500 mg', 'AX2604', 2, 120, 100], ['Ibuprofeno', '400 mg', 'IB2708', 18, 300, 100],
            ['Enalapril', '10 mg', 'EN2705', 16, 240, 90], ['Metformina', '850 mg', 'MF2709', 22, 360, 120],
            ['Nitrofurantoína', '100 mg', 'NF2612', 12, 40, 60], ['Sales de rehidratación oral', '27,9 g', 'SR2710', 24, 150, 50],
            ['Albendazol', '400 mg', 'AL2606', 6, 80, 0], ['Sulfato ferroso', '200 mg', 'SF2711', 23, 500, 0],
        ] as [$nombre, $concentracion, $lote, $meses, $cantidad, $minimo]) {
            $m = $medicamento($nombre, $concentracion);
            $m->update(['stock_minimo' => $minimo]);
            $filas[] = ['medicamento_id' => $m->id, 'numero' => $lote, 'vencimiento' => today()->addMonths($meses)->endOfMonth()->toDateString(), 'cantidad' => $cantidad];
        }
        $inventario->ingresar($centro->id, 'Nota de remisión CEASS 0001 (demostración)', $filas, null);

        // Un lote que venció y todavía no se dio de baja.
        $inventario->ingresar($centro->id, 'Saldo anterior (demostración)', [[
            'medicamento_id' => $medicamento('Amoxicilina', '250 mg/5 mL')->id, 'numero' => 'AS2510', 'vencimiento' => today()->subMonth()->endOfMonth()->toDateString(), 'cantidad' => 12,
        ]], null);

        foreach (Paciente::where('sin_documento', false)->orderBy('apellido_materno')->limit(2)->get() as $paciente) {
            $recepcion->enPapel($paciente, $centro->id, 'Dr. Juan Pérez (Hospital Municipal)', [
                ['medicamento_id' => $medicamento('Paracetamol', '500 mg')->id, 'cantidad' => 10, 'indicaciones' => '1 comprimido cada 8 horas si hay dolor.'],
                ['medicamento_id' => $medicamento('Amoxicilina', '500 mg')->id, 'cantidad' => 21, 'indicaciones' => '1 cápsula cada 8 horas por 7 días.'],
            ]);
        }
    }
}
