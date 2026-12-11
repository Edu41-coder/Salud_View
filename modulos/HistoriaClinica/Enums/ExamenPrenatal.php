<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/** Exámenes de la embarazada del carnet perinatal (Etapa 15). */
enum ExamenPrenatal: string
{
    use ConEtiquetas;

    case GrupoFactor = 'grupo_factor';
    case Hemoglobina = 'hemoglobina';
    case Vih = 'vih';
    case Sifilis = 'sifilis';
    case Glucemia = 'glucemia';
    case Orina = 'orina';
    case HepatitisB = 'hepatitis_b';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::GrupoFactor => 'Grupo sanguíneo y factor Rh',
            self::Hemoglobina => 'Hemoglobina',
            self::Vih => 'Prueba rápida de VIH',
            self::Sifilis => 'Prueba rápida de sífilis',
            self::Glucemia => 'Glucemia',
            self::Orina => 'Examen general de orina',
            self::HepatitisB => 'Hepatitis B',
            self::Otro => 'Otro',
        };
    }
}
