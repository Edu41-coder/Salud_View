<?php

namespace Modulos\Citas\Console;

use App\Models\Centro;
use App\Support\Salud;
use Illuminate\Console\Command;
use Modulos\Citas\Services\GeneradorCupos;

class GenerarCupos extends Command
{
    protected $signature = 'salud:generar-cupos
                            {--dias= : Días hacia adelante (por defecto SALUD_CITAS_DIAS_AGENDA)}
                            {--centro= : Código de un centro (solo en el central)}';

    protected $description = 'Genera los cupos de la agenda a partir de los horarios de atención';

    public function handle(GeneradorCupos $generador): int
    {
        $dias = $this->option('dias') !== null ? (int) $this->option('dias') : (int) config('citas.dias_agenda');

        if ($dias < 1 || $dias > 366) {
            $this->error('--dias debe estar entre 1 y 366.');

            return self::FAILURE;
        }

        // En modo local solo se genera la agenda del propio centro.
        $codigo = Salud::esLocal() ? Salud::centro() : $this->option('centro');
        $centros = Centro::activos()->when($codigo, fn ($q) => $q->where('codigo', $codigo))->get();

        if ($centros->isEmpty()) {
            $this->warn($codigo ? "No existe un centro activo con el código {$codigo}." : 'No hay centros activos.');

            return self::FAILURE;
        }

        foreach ($centros as $centro) {
            $creados = $generador->generar($centro, today(), $dias);
            $this->info("{$centro->codigo}: {$creados} cupos nuevos para los próximos {$dias} días.");
        }

        return self::SUCCESS;
    }
}
