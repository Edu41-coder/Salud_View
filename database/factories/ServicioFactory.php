<?php

namespace Database\Factories;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Servicio>
 */
class ServicioFactory extends Factory
{
    public function definition(): array
    {
        $nombre = fake()->unique()->randomElement([
            'Medicina General', 'Pediatría', 'Odontología', 'Ginecología', 'Enfermería',
            'Nutrición', 'Psicología', 'Medicina Interna', 'Traumatología', 'Cardiología',
        ]);

        return [
            'codigo' => strtoupper(substr(iconv('UTF-8', 'ASCII//TRANSLIT', $nombre), 0, 3)).fake()->unique()->numerify('##'),
            'nombre' => $nombre,
            'activo' => true,
        ];
    }
}
