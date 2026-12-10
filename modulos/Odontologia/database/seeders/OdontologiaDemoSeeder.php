<?php

namespace Modulos\Odontologia\database\seeders;

use App\Enums\Profesion;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\Seeder;
use Modulos\Odontologia\Models\Atencion;
use Modulos\Odontologia\Services\RegistroOdontologico;

/**
 * Atenciones del odontólogo de demostración (Dr. Choque). Solo desarrollo.
 */
class OdontologiaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $odontologo = Personal::where('profesion', Profesion::Odontologia)->where('activo', true)->first();
        if (! $odontologo || Atencion::query()->exists()) {
            return;
        }

        $registro = app(RegistroOdontologico::class);
        $pacientes = Paciente::where('sin_documento', false)->where('centro_registro_id', $odontologo->centro_id)
            ->orderBy('apellido_materno')->limit(4)->get();

        foreach ($pacientes as $n => $paciente) {
            $atencion = $registro->registrar($paciente, $odontologo, [
                'motivo' => $n % 2 ? 'Control y limpieza.' : 'Dolor en muela al masticar.',
                'hallazgos' => [
                    ['pieza' => 16, 'cara' => 'O', 'hallazgo' => 'caries'],
                    ['pieza' => 26, 'cara' => 'O', 'hallazgo' => 'obturado'],
                    ['pieza' => 36, 'cara' => 'D', 'hallazgo' => 'caries'],
                    ['pieza' => 46, 'cara' => null, 'hallazgo' => $n % 2 ? 'ausente' : 'extraccion'],
                    ['pieza' => 11, 'cara' => 'V', 'hallazgo' => 'sellante'],
                ],
                'procedimientos' => [['tipo' => 'examen', 'pieza' => null], ['tipo' => $n % 2 ? 'profilaxis' : 'obturacion', 'pieza' => $n % 2 ? null : 16]],
                'observaciones' => 'Plan: obturar 36, control en 6 meses.',
            ]);
            // Atenciones repartidas en el último mes.
            $atencion->update(['fecha' => now()->subDays(3 + $n * 6)->setTime(9 + $n, 0)]);
        }
    }
}
