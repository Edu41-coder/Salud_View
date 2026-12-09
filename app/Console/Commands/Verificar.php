<?php

namespace App\Console\Commands;

use App\Support\Diagnostico;
use Illuminate\Console\Command;

/**
 * Lista de revisión de la instalación, para el técnico: qué está bien y qué falta.
 */
class Verificar extends Command
{
    protected $signature = 'salud:verificar';

    protected $description = 'Revisa la instalación: configuración, base de datos, tareas programadas, respaldos y sincronización';

    public function handle(Diagnostico $diagnostico): int
    {
        $filas = $diagnostico->revisar();
        $marcas = [Diagnostico::OK => '<info>✔ bien</info>', Diagnostico::AVISO => '<comment>! revisar</comment>', Diagnostico::ERROR => '<error>✖ falla</error>'];

        $this->table(['Revisión', 'Estado', 'Detalle'], array_map(
            fn (array $f) => [$f['nombre'], $marcas[$f['estado']], $f['detalle']],
            $filas,
        ));

        $errores = count(array_filter($filas, fn (array $f) => $f['estado'] === Diagnostico::ERROR));

        if ($errores > 0) {
            $this->error("Hay {$errores} ".($errores === 1 ? 'problema' : 'problemas').' que corregir antes de atender.');

            return self::FAILURE;
        }

        $this->info('La instalación está lista.');

        return self::SUCCESS;
    }
}
