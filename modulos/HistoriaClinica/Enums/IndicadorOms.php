<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/** Indicadores de los patrones de crecimiento infantil de la OMS (0 a 5 años). */
enum IndicadorOms: string
{
    use ConEtiquetas;

    case PesoEdad = 'peso_edad';         // x = edad en días
    case TallaEdad = 'talla_edad';       // x = edad en días
    case PesoLongitud = 'peso_longitud'; // x = longitud en cm (menores de 2 años)
    case PesoEstatura = 'peso_estatura'; // x = estatura en cm (de 2 años en adelante)

    public function etiqueta(): string
    {
        return match ($this) {
            self::PesoEdad => 'Peso para la edad',
            self::TallaEdad => 'Longitud/talla para la edad',
            self::PesoLongitud => 'Peso para la longitud',
            self::PesoEstatura => 'Peso para la estatura',
        };
    }

    /** Los indicadores de peso se corrigen más allá de ±3 Z (recomendación de la OMS). */
    public function dePeso(): bool
    {
        return $this !== self::TallaEdad;
    }
}
