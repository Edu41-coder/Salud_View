<?php

namespace Modulos\Citas\Exceptions;

use RuntimeException;

/**
 * Falta la clave QR del centro, o no es válida.
 */
class ClaveQrNoConfigurada extends RuntimeException
{
    public static function local(): self
    {
        return new self('Este centro no tiene clave QR: ejecuta "php artisan salud:qr-clave" en el servidor local (SALUD_QR_KEY en .env).');
    }

    public static function central(string $centro): self
    {
        return new self("El centro {$centro} no tiene clave QR: ejecuta \"php artisan salud:qr-clave --centro={$centro}\" en el servidor central.");
    }

    public static function otroCentro(string $centro): self
    {
        return new self("Este servidor local solo tiene la clave de su propio centro, no la de {$centro}.");
    }

    public static function invalida(): self
    {
        return new self('La clave QR no es válida: debe tener la forma "base64:..." con 32 bytes. Genera una nueva con "php artisan salud:qr-clave".');
    }
}
