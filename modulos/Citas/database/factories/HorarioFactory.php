<?php

namespace Modulos\Citas\database\factories;

use App\Models\Centro;
use App\Models\Consultorio;
use App\Models\Personal;
use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modulos\Citas\Models\Horario;

/**
 * @extends Factory<Horario>
 */
class HorarioFactory extends Factory
{
    protected $model = Horario::class;

    public function definition(): array
    {
        // 08:00–12:00 con atenciones de 20 min = 12 cupos.
        return [
            'centro_id' => Centro::factory(),
            'personal_id' => fn (array $a) => Personal::factory()->create(['centro_id' => $a['centro_id']])->id,
            'servicio_id' => Servicio::factory(),
            'consultorio_id' => fn (array $a) => Consultorio::factory()->create(['centro_id' => $a['centro_id']])->id,
            'dia_semana' => 1,
            'hora_inicio' => '08:00',
            'hora_fin' => '12:00',
            'duracion_min' => 20,
            'cupos_online' => 4,
            'cupos_presencial' => 6,
            'cupos_prioridad' => 2,
            'vigente_desde' => now()->startOfWeek()->toDateString(),
            'vigente_hasta' => null,
        ];
    }
}
