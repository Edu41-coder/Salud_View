<?php

namespace Modulos\Citas\Services\Qr;

use Modulos\Citas\Exceptions\QrRechazado;

/**
 * Contenido de un QR de cita, sin datos personales:
 *
 *   SV1|cita_id|centro|fecha|hora|firma
 *   firma = base64url( HMAC-SHA256("SV1|cita_id|centro|fecha|hora|CI", clave)[0..12] )
 */
final readonly class DatosQr
{
    public const VERSION = 'SV1';

    public function __construct(
        public string $citaId,
        public string $centro,
        public string $fecha,
        public string $hora,
        public string $firma = '',
    ) {}

    /**
     * Interpreta el texto leído por el lector o la cámara. Solo comprueba el formato:
     * la firma la comprueba ValidadorQr.
     */
    public static function leer(string $texto): self
    {
        $partes = explode('|', trim($texto));

        if (count($partes) !== 6) {
            throw new QrRechazado('El código leído no es un QR de cita de Salud View.');
        }

        [$version, $citaId, $centro, $fecha, $hora, $firma] = $partes;

        if ($version !== self::VERSION) {
            throw new QrRechazado("Versión de QR no admitida ({$version}).");
        }

        $valido = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $citaId)
            && preg_match('/^[A-Z0-9-]{2,20}$/', $centro)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) && checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4))
            && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)
            && preg_match('/^[A-Za-z0-9_-]{16}$/', $firma);

        if (! $valido) {
            throw new QrRechazado('El QR está dañado o fue modificado.');
        }

        return new self($citaId, $centro, $fecha, $hora, $firma);
    }

    public function conFirma(string $firma): self
    {
        return new self($this->citaId, $this->centro, $this->fecha, $this->hora, $firma);
    }

    /**
     * Lo que se firma: los datos de la cita más el documento del paciente.
     */
    public function mensaje(string $documento): string
    {
        return implode('|', [self::VERSION, $this->citaId, $this->centro, $this->fecha, $this->hora, $documento]);
    }

    public function texto(): string
    {
        return implode('|', [self::VERSION, $this->citaId, $this->centro, $this->fecha, $this->hora, $this->firma]);
    }
}
