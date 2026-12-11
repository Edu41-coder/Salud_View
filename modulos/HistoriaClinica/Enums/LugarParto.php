<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/** Dónde ocurrió el parto (Etapa 15): «este centro» cuenta como parto institucional del centro. */
enum LugarParto: string
{
    use ConEtiquetas;

    case EsteCentro = 'este_centro';
    case OtroEstablecimiento = 'otro_establecimiento';
    case Domicilio = 'domicilio';
    case EnCamino = 'en_camino';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EsteCentro => 'En este centro',
            self::OtroEstablecimiento => 'En otro establecimiento de salud',
            self::Domicilio => 'En el domicilio',
            self::EnCamino => 'En el camino',
        };
    }
}
