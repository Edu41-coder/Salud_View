<?php

namespace App\Respaldo;

use RuntimeException;

/**
 * Cifrado de los respaldos de la base de datos (AES-256-GCM, por bloques de 1 MiB, para
 * no cargar el archivo entero en memoria).
 *
 * Formato: «SVRESP1\n» y luego, por cada bloque,
 *   nonce (12) · etiqueta (16) · final (1) · largo (4) · datos cifrados
 * El número de bloque y la marca de final van autenticados: un archivo alterado,
 * reordenado o cortado no se puede descifrar.
 */
final class CifradoRespaldo
{
    public const MAGIA = "SVRESP1\n";

    public const EXTENSION = '.sql.gz.cif';

    private const BLOQUE = 1048576;

    private const CIFRADO = 'aes-256-gcm';

    private function __construct(private readonly string $clave) {}

    /**
     * @param  string  $clave  «base64:» + 32 bytes (php artisan salud:respaldo --generar-clave).
     */
    public static function conClave(?string $clave): self
    {
        $bytes = is_string($clave) && str_starts_with($clave, 'base64:') ? base64_decode(substr($clave, 7), true) : false;

        if ($bytes === false || strlen($bytes) !== 32) {
            throw new RuntimeException('La clave de respaldo (SALUD_RESPALDO_CLAVE) falta o no es válida.');
        }

        return new self($bytes);
    }

    public static function generarClave(): string
    {
        return 'base64:'.base64_encode(random_bytes(32));
    }

    /**
     * @param  resource  $entrada
     * @param  resource  $salida
     */
    public function cifrar($entrada, $salida): void
    {
        fwrite($salida, self::MAGIA);

        $indice = 0;
        $actual = $this->leer($entrada, self::BLOQUE);

        do {
            $siguiente = $this->leer($entrada, self::BLOQUE);
            $final = $siguiente === '';
            $nonce = random_bytes(12);
            $etiqueta = '';
            $datos = openssl_encrypt($actual, self::CIFRADO, $this->clave, OPENSSL_RAW_DATA, $nonce, $etiqueta, $this->aad($indice, $final));

            fwrite($salida, $nonce.$etiqueta.($final ? "\1" : "\0").pack('N', strlen($datos)).$datos);

            $actual = $siguiente;
            $indice++;
        } while (! $final);
    }

    /**
     * @param  resource  $entrada
     * @param  resource  $salida
     */
    public function descifrar($entrada, $salida): void
    {
        if ($this->leer($entrada, strlen(self::MAGIA)) !== self::MAGIA) {
            throw new RuntimeException('El archivo no es un respaldo de Salud View.');
        }

        $indice = 0;

        do {
            $cabecera = $this->leer($entrada, 33);
            if (strlen($cabecera) !== 33) {
                throw new RuntimeException('El respaldo está incompleto (cortado).');
            }

            $final = $cabecera[28] === "\1";
            $largo = unpack('N', substr($cabecera, 29, 4))[1];
            $datos = $this->leer($entrada, $largo);
            $claro = strlen($datos) === $largo
                ? openssl_decrypt($datos, self::CIFRADO, $this->clave, OPENSSL_RAW_DATA, substr($cabecera, 0, 12), substr($cabecera, 12, 16), $this->aad($indice, $final))
                : false;

            if ($claro === false) {
                throw new RuntimeException('No se pudo descifrar el respaldo: la clave no es la correcta o el archivo está dañado.');
            }

            fwrite($salida, $claro);
            $indice++;
        } while (! $final);

        if ($this->leer($entrada, 1) !== '') {
            throw new RuntimeException('El respaldo tiene datos de más después del final.');
        }
    }

    private function aad(int $indice, bool $final): string
    {
        return pack('J', $indice).($final ? "\1" : "\0");
    }

    /**
     * @param  resource  $flujo
     */
    private function leer($flujo, int $bytes): string
    {
        $leido = '';

        while (strlen($leido) < $bytes && ! feof($flujo)) {
            $parte = fread($flujo, $bytes - strlen($leido));
            if ($parte === false || $parte === '') {
                break;
            }
            $leido .= $parte;
        }

        return $leido;
    }
}
