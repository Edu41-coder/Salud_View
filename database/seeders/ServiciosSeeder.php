<?php

namespace Database\Seeders;

use App\Models\Servicio;
use Illuminate\Database\Seeder;

/**
 * Catálogo nacional inicial de servicios. Necesario también en producción.
 */
class ServiciosSeeder extends Seeder
{
    public const SERVICIOS = [
        'MGEN' => 'Medicina General',
        'PED' => 'Pediatría',
        'ODO' => 'Odontología',
        'GOB' => 'Ginecología y Obstetricia',
        'ENF' => 'Enfermería',
        'NUT' => 'Nutrición',
        'PSI' => 'Psicología',
        'MINT' => 'Medicina Interna',
    ];

    public function run(): void
    {
        foreach (self::SERVICIOS as $codigo => $nombre) {
            Servicio::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'activo' => true]);
        }
    }
}
