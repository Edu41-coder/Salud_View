<?php

namespace Modulos\Odontologia\Enums;

use App\Enums\ConEtiquetas;

enum Procedimiento: string
{
    use ConEtiquetas;

    case Examen = 'examen';
    case Profilaxis = 'profilaxis';
    case Fluor = 'fluor';
    case Sellante = 'sellante';
    case Obturacion = 'obturacion';
    case Exodoncia = 'exodoncia';
    case Destartraje = 'destartraje';
    case Endodoncia = 'endodoncia';
    case Urgencia = 'urgencia';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Examen => 'Examen y diagnóstico',
            self::Profilaxis => 'Profilaxis',
            self::Fluor => 'Aplicación de flúor',
            self::Sellante => 'Sellante',
            self::Obturacion => 'Obturación',
            self::Exodoncia => 'Exodoncia',
            self::Destartraje => 'Destartraje',
            self::Endodoncia => 'Endodoncia',
            self::Urgencia => 'Atención de urgencia',
            self::Otro => 'Otro',
        };
    }
}
