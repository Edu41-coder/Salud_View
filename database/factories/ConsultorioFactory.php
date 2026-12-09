<?php

namespace Database\Factories;

use App\Models\Centro;
use App\Models\Consultorio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultorio>
 */
class ConsultorioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'centro_id' => Centro::factory(),
            'nombre' => 'Consultorio '.fake()->unique()->numberBetween(1, 99),
            'activo' => true,
        ];
    }
}
