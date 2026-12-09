<?php

namespace Modulos\Citas\Enums;

use App\Enums\ConEtiquetas;

/**
 * Por dónde se obtuvo la cita.
 */
enum CanalOrigen: string
{
    use ConEtiquetas;

    case Ventanilla = 'ventanilla';
    case Web = 'web';
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';
    case Telefono = 'telefono';
    case Promotor = 'promotor';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ventanilla => 'Ventanilla',
            self::Web => 'Web',
            self::Whatsapp => 'WhatsApp',
            self::Sms => 'SMS',
            self::Telefono => 'Teléfono',
            self::Promotor => 'Promotor de salud',
        };
    }
}
