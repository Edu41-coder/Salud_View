<?php

namespace Modulos\Citas\Services\Qr;

use App\Models\Paciente;
use Modulos\Citas\Models\Cita;

/**
 * Firma de los QR de cita y código corto de respaldo. El documento del paciente entra
 * en el cálculo pero nunca viaja en el QR: quien encuentre el QR no ve nada personal,
 * y la firma solo coincide con el carnet de su dueño.
 */
class FirmaQr
{
    /** Alfabeto de Crockford: sin I, L, O ni U, para que no se confundan al dictarlo. */
    private const ALFABETO = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const BYTES_FIRMA = 12;

    public function __construct(private readonly ClavesQr $claves) {}

    /**
     * Datos firmados del QR de una cita (con su cupo, centro y paciente cargados).
     */
    public function paraCita(Cita $cita): DatosQr
    {
        $datos = self::datosDe($cita);

        return $datos->conFirma(self::firmar($datos, self::documentoDe($cita->paciente), $this->claves->paraFirmar($cita->centro)));
    }

    public function codigoCortoPara(Cita $cita): string
    {
        return self::codigoCorto(self::datosDe($cita), self::documentoDe($cita->paciente), $this->claves->paraFirmar($cita->centro));
    }

    public static function datosDe(Cita $cita): DatosQr
    {
        return new DatosQr($cita->id, $cita->centro->codigo, $cita->cupo->fecha->toDateString(), substr($cita->cupo->hora, 0, 5));
    }

    public static function firmar(DatosQr $datos, string $documento, string $clave): string
    {
        $hmac = hash_hmac('sha256', $datos->mensaje(self::normalizarDocumento($documento)), $clave, true);

        return rtrim(strtr(base64_encode(substr($hmac, 0, self::BYTES_FIRMA)), '+/', '-_'), '=');
    }

    /**
     * Código de 8 caracteres (XXXX-XXXX) para escribir a mano si el QR no se puede leer.
     */
    public static function codigoCorto(DatosQr $datos, string $documento, string $clave): string
    {
        $hmac = hash_hmac('sha256', 'CORTO|'.$datos->mensaje(self::normalizarDocumento($documento)), $clave, true);

        // 40 bits = 8 caracteres de 5 bits.
        $bits = '';
        foreach (str_split(substr($hmac, 0, 5)) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $codigo = '';
        foreach (str_split($bits, 5) as $grupo) {
            $codigo .= self::ALFABETO[bindec($grupo)];
        }

        return substr($codigo, 0, 4).'-'.substr($codigo, 4);
    }

    /**
     * Normaliza lo que escribe el personal: «abcd efgh», «ABCD-EFGH», O por 0, I o L por 1.
     */
    public static function normalizarCodigoCorto(string $texto): ?string
    {
        $limpio = strtr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $texto)), ['O' => '0', 'I' => '1', 'L' => '1']);

        if (strlen($limpio) !== 8 || strspn($limpio, self::ALFABETO) !== 8) {
            return null;
        }

        return substr($limpio, 0, 4).'-'.substr($limpio, 4);
    }

    /**
     * Documento que entra en la firma: CI con complemento (sin expedición) o el código
     * temporal de quien no tiene documento.
     */
    public static function documentoDe(Paciente $paciente): string
    {
        return self::normalizarDocumento($paciente->sin_documento
            ? (string) $paciente->codigo_temporal
            : $paciente->ci.$paciente->ci_complemento);
    }

    /**
     * «7845123-1b», «7845123 1B» y «78451231B» son el mismo documento.
     */
    public static function normalizarDocumento(string $documento): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $documento));
    }
}
