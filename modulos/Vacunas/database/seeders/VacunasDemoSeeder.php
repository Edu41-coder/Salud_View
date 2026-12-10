<?php

namespace Modulos\Vacunas\database\seeders;

use App\Enums\Sexo;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\Seeder;
use Modulos\Vacunas\Models\Dosis;
use Modulos\Vacunas\Services\Vacunacion;

/**
 * Dos niños: uno al día y otro con dosis atrasadas (aparece en el seguimiento). Solo desarrollo.
 */
class VacunasDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(EsquemaSeeder::class);

        $personal = Personal::whereHas('usuario', fn ($q) => $q->where('usuario', 'enf.ticona'))->first()
            ?? Personal::where('activo', true)->first();
        if (! $personal || Dosis::query()->exists()) {
            return;
        }

        $vacunacion = app(Vacunacion::class);

        // [nombre, sexo, edad en días, dosis: [vacuna, dosis, días de edad]]
        foreach ([
            ['Thiago', Sexo::Masculino, 200, [['BCG', 1, 1], ['PENTA', 1, 61], ['POLIO', 1, 61], ['ROTA', 1, 61], ['NEUMO', 1, 61],
                ['PENTA', 2, 122], ['POLIO', 2, 122], ['ROTA', 2, 122], ['NEUMO', 2, 122], ['PENTA', 3, 183], ['POLIO', 3, 183], ['NEUMO', 3, 183], ['INFLU', 1, 185]]],
            ['Camila', Sexo::Femenino, 300, [['BCG', 1, 2], ['PENTA', 1, 65], ['POLIO', 1, 65]]],
        ] as [$nombre, $sexo, $edad, $dosis]) {
            $nino = Paciente::factory()->create([
                'nombres' => $nombre, 'sexo' => $sexo, 'fecha_nacimiento' => today()->subDays($edad), 'centro_registro_id' => $personal->centro_id,
            ]);
            foreach ($dosis as $i => [$vacuna, $numero, $dias]) {
                $vacunacion->registrar($nino, $personal, [
                    'vacuna' => $vacuna, 'dosis' => $numero, 'fecha' => today()->subDays($edad - $dias)->toDateString(),
                    'lote' => 'L'.(2600 + $i), 'externa' => $vacuna === 'BCG', // la BCG se puso en el hospital donde nació
                ]);
            }
        }
    }
}
