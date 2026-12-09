<?php

namespace Database\Factories;

use App\Enums\Departamento;
use App\Enums\Idioma;
use App\Models\Centro;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paciente>
 */
class PacienteFactory extends Factory
{
    public function definition(): array
    {
        $sexo = fake()->randomElement(['F', 'M']);

        return [
            'ci' => NombresBolivianos::ci(),
            'ci_complemento' => fake()->optional(0.1, '')->bothify('#?'),
            'ci_expedido' => fake()->randomElement(Departamento::cases()),
            'sin_documento' => false,
            'nombres' => NombresBolivianos::nombre($sexo),
            'apellido_paterno' => NombresBolivianos::apellido(),
            'apellido_materno' => NombresBolivianos::apellido(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-85 years', '-1 month'),
            'sexo' => $sexo,
            'celular' => fake()->optional(0.8)->numerify(fake()->randomElement(['6#######', '7#######'])),
            'idioma' => fake()->randomElement([Idioma::Castellano, Idioma::Castellano, Idioma::Castellano, Idioma::Aymara, Idioma::Quechua]),
            'centro_registro_id' => Centro::factory(),
        ];
    }

    public function sinDocumento(): static
    {
        return $this->state(fn () => [
            'ci' => null,
            'ci_complemento' => '',
            'ci_expedido' => null,
            'sin_documento' => true,
            'fecha_nacimiento' => fake()->dateTimeBetween('-10 years', '-1 month'),
        ]);
    }
}
