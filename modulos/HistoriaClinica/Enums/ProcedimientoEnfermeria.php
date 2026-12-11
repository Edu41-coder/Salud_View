<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/**
 * Procedimientos de la atención de enfermería (Etapa 18). Lista inicial, a revisar con
 * enfermería del piloto y con lo que pide el SNIS: si cambia, se cambia solo aquí (los
 * valores guardados no se renombran).
 */
enum ProcedimientoEnfermeria: string
{
    use ConEtiquetas;

    case Curacion = 'curacion';
    case Inyectable = 'inyectable';
    case Nebulizacion = 'nebulizacion';
    case ControlPresion = 'control_presion';
    case RetiroPuntos = 'retiro_puntos';
    case TomaMuestra = 'toma_muestra';
    case Educacion = 'educacion';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Curacion => 'Curación',
            self::Inyectable => 'Inyectable',
            self::Nebulizacion => 'Nebulización',
            self::ControlPresion => 'Control de presión arterial',
            self::RetiroPuntos => 'Retiro de puntos',
            self::TomaMuestra => 'Toma de muestra',
            self::Educacion => 'Educación en salud',
            self::Otro => 'Otro',
        };
    }
}
