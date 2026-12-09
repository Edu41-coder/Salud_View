<?php

namespace Database\Factories;

use App\Enums\Departamento;
use App\Enums\TipoCentro;
use App\Models\Centro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Centro>
 */
class CentroFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => 'CS-'.fake()->unique()->numerify('###'),
            'nombre' => 'Centro de Salud '.fake()->randomElement(['Villa Fátima', 'Alto Lima', 'San Antonio', 'Villa Adela', 'Pampahasi', 'Plan 3000']),
            'tipo' => TipoCentro::CentroAmbulatorio,
            'departamento' => Departamento::LaPaz,
            'municipio' => 'La Paz',
            'activo' => true,
        ];
    }
}
