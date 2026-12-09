<?php

namespace Database\Factories;

use App\Enums\Profesion;
use App\Models\Centro;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Personal>
 */
class PersonalFactory extends Factory
{
    public function definition(): array
    {
        $sexo = fake()->randomElement(['F', 'M']);

        return [
            'centro_id' => Centro::factory(),
            'ci' => NombresBolivianos::ci(),
            'nombres' => NombresBolivianos::nombre($sexo),
            'apellidos' => NombresBolivianos::apellido().' '.NombresBolivianos::apellido(),
            'profesion' => Profesion::Medico,
            'matricula_profesional' => fake()->bothify('??-####'),
            'activo' => true,
        ];
    }
}
