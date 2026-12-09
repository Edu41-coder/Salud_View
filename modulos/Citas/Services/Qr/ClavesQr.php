<?php

namespace Modulos\Citas\Services\Qr;

use App\Models\Centro;
use App\Support\Salud;
use Modulos\Citas\Exceptions\ClaveQrNoConfigurada;
use Modulos\Citas\Models\ClaveQr;

/**
 * Claves HMAC de los centros. Una por centro:
 *   - modo local: la del propio centro, en .env (SALUD_QR_KEY y SALUD_QR_KEY_ANTERIOR);
 *   - modo central: la de cada centro, cifrada en cit_claves_qr.
 * Durante una rotación, la anterior solo sirve para validar, nunca para firmar.
 */
class ClavesQr
{
    public const PREFIJO = 'base64:';

    public static function generar(): string
    {
        return self::PREFIJO.base64_encode(random_bytes(32));
    }

    /**
     * Clave con la que se firman los QR nuevos del centro.
     */
    public function paraFirmar(Centro $centro): string
    {
        return $this->claves($centro)[0];
    }

    /**
     * Claves que se aceptan al validar: la actual y, si hay, la anterior.
     *
     * @return non-empty-list<string>
     */
    public function paraValidar(Centro $centro): array
    {
        return $this->claves($centro);
    }

    /**
     * @return non-empty-list<string> Bytes de las claves, la actual primero.
     */
    private function claves(Centro $centro): array
    {
        if (Salud::esLocal()) {
            if ($centro->codigo !== Salud::centro()) {
                throw ClaveQrNoConfigurada::otroCentro($centro->codigo);
            }
            $actual = config('citas.qr.clave');
            $anterior = config('citas.qr.clave_anterior');
            $falta = ClaveQrNoConfigurada::local();
        } else {
            $registro = ClaveQr::where('centro_id', $centro->id)->first();
            $actual = $registro?->clave;
            $anterior = $registro?->clave_anterior;
            $falta = ClaveQrNoConfigurada::central($centro->codigo);
        }

        if (blank($actual)) {
            throw $falta;
        }

        return array_values(array_filter([self::decodificar($actual), filled($anterior) ? self::decodificar($anterior) : null]));
    }

    public static function decodificar(string $clave): string
    {
        $bytes = str_starts_with($clave, self::PREFIJO) ? base64_decode(substr($clave, strlen(self::PREFIJO)), true) : false;

        if ($bytes === false || strlen($bytes) < 32) {
            throw ClaveQrNoConfigurada::invalida();
        }

        return $bytes;
    }
}
