<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use RuntimeException;

/**
 * Cifra un texto con la clave de la red (SALUD_RED_CLAVE), la misma en el central y en
 * todos los centros. Es para los pocos datos clínicos que viajan entre centros (la hoja
 * de referencia y su contrarreferencia): los que se quedan en el centro usan el cast
 * «encrypted» (APP_KEY, distinta en cada instalación).
 *
 * La clave de cifrado se deriva de la clave de la red, para no usar la misma clave en
 * dos cosas (también calcula los ids de los pacientes).
 */
class CifradoRed implements CastsAttributes
{
    private static ?Encrypter $encrypter = null;

    private static ?string $claveUsada = null;

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::encrypter()->decryptString($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null || $value === '' ? null : self::encrypter()->encryptString((string) $value);
    }

    public static function disponible(): bool
    {
        return filled(config('salud.red_clave'));
    }

    private static function encrypter(): Encrypter
    {
        $clave = (string) config('salud.red_clave');
        if ($clave === '') {
            throw new RuntimeException('Falta SALUD_RED_CLAVE: los datos que viajan entre centros se cifran con la clave de la red.');
        }

        if (self::$claveUsada !== $clave) {
            self::$encrypter = new Encrypter(hash_hmac('sha256', 'salud-view|datos-compartidos', $clave, true), 'aes-256-gcm');
            self::$claveUsada = $clave;
        }

        return self::$encrypter;
    }
}
