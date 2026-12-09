<?php

namespace Modulos\Citas\database\seeders;

use App\Models\Centro;
use App\Models\Consultorio;
use App\Models\Personal;
use App\Models\Servicio;
use Illuminate\Database\Seeder;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\GeneradorCupos;

/**
 * Horarios de lunes a viernes para los profesionales del centro de demostración,
 * y su agenda de los próximos días.
 * Lo ejecuta Database\Seeders\DemoSeeder (solo fuera de producción).
 */
class HorariosDemoSeeder extends Seeder
{
    /** CI del profesional => [servicio, consultorio, desde, hasta] */
    private const HORARIOS = [
        '4567812' => ['MGEN', 'Consultorio 1', '08:00', '12:00'],
        '5678923' => ['MGEN', 'Consultorio 1', '14:00', '18:00'],
        '6789034' => ['PED', 'Consultorio 2', '08:00', '12:00'],
        '7890145' => ['ODO', 'Consultorio 3', '08:00', '13:00'],
    ];

    public function run(GeneradorCupos $generador): void
    {
        $centros = [];

        foreach (self::HORARIOS as $ci => [$codigoServicio, $nombreConsultorio, $desde, $hasta]) {
            $profesional = Personal::where('ci', $ci)->first();
            if (! $profesional) {
                continue;
            }

            $centro = Centro::findOrFail($profesional->centro_id);
            $centros[$centro->id] = $centro;
            $servicio = Servicio::where('codigo', $codigoServicio)->firstOrFail();
            $consultorio = Consultorio::where('centro_id', $centro->id)->where('nombre', $nombreConsultorio)->firstOrFail();

            foreach (range(1, 5) as $dia) {
                Horario::firstOrCreate(
                    ['personal_id' => $profesional->id, 'dia_semana' => $dia, 'hora_inicio' => $desde],
                    [
                        'centro_id' => $centro->id,
                        'servicio_id' => $servicio->id,
                        'consultorio_id' => $consultorio->id,
                        'hora_fin' => $hasta,
                        'duracion_min' => 20,
                        'cupos_online' => 4,
                        'cupos_presencial' => 6,
                        'cupos_prioridad' => 2,
                        'vigente_desde' => now()->startOfMonth()->toDateString(),
                    ],
                );
            }
        }

        // Agenda de los próximos días, para que la demostración ya muestre cupos.
        foreach ($centros as $centro) {
            $generador->generar($centro);
        }
    }
}
