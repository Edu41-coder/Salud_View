<?php

namespace Modulos\HistoriaClinica\Console;

use App\Enums\Sexo;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Modulos\HistoriaClinica\Enums\IndicadorOms;
use Modulos\HistoriaClinica\Services\ImportadorOms;

/**
 * Carga las tablas de los patrones de crecimiento infantil de la OMS (puntajes Z).
 */
class ImportarOms extends Command
{
    protected $signature = 'salud:oms
        {archivo : Tabla expandida de la OMS (txt o csv) o un CSV con indicador;sexo;x;l;m;s}
        {--indicador= : peso_edad, talla_edad, peso_longitud o peso_estatura (para una tabla de la OMS)}
        {--sexo= : F o M (para una tabla de la OMS)}';

    protected $description = 'Importa las tablas LMS de crecimiento infantil de la OMS para los puntajes Z';

    public function handle(ImportadorOms $importador): int
    {
        $archivo = (string) $this->argument('archivo');
        if (! is_readable($archivo)) {
            $this->error("No se puede leer «{$archivo}».");

            return self::FAILURE;
        }

        $indicador = $this->option('indicador') ? IndicadorOms::tryFrom((string) $this->option('indicador')) : null;
        $sexo = $this->option('sexo') ? Sexo::tryFrom(strtoupper((string) $this->option('sexo'))) : null;
        if (($this->option('indicador') && ! $indicador) || ($this->option('sexo') && ! $sexo)) {
            $this->error('Indicador o sexo desconocido. Indicadores: '.implode(', ', IndicadorOms::valores()).'. Sexo: F o M.');

            return self::FAILURE;
        }

        try {
            $filas = $importador->importar($archivo, $indicador, $sexo);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$filas} filas importadas.");

        return self::SUCCESS;
    }
}
