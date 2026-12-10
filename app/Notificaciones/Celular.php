<?php

namespace App\Notificaciones;

/**
 * Números de celular de Bolivia: 8 dígitos que empiezan con 6 o 7. Los canales reciben
 * el número en formato internacional (+591…).
 */
final class Celular
{
    public const PREFIJO = '+591';

    /** «7123-4567», «+591 71234567» → «+59171234567»; null si no es un celular válido. */
    public static function internacional(?string $numero): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $numero);
        if (strlen($digitos) === 11 && str_starts_with($digitos, '591')) {
            $digitos = substr($digitos, 3);
        }

        return preg_match('/^[67]\d{7}$/', $digitos) ? self::PREFIJO.$digitos : null;
    }
}
