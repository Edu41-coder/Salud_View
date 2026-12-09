<?php

namespace Modulos\Citas\Services\Qr;

use App\Models\Centro;
use Carbon\CarbonImmutable;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Exceptions\QrRechazado;
use Modulos\Citas\Exceptions\QrRequiereDocumento;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\QrUsado;

/**
 * Valida en ventanilla un QR o un código corto, sin internet:
 *
 *   1. formato y versión;   2. centro y fecha (este centro, hoy);
 *   3. documento: de la cita local o, si no se sincronizó, el que se escribe del carnet;
 *   4. firma (hash_equals con la clave actual o la anterior);   5. uso único.
 */
class ValidadorQr
{
    public function __construct(private readonly ClavesQr $claves) {}

    /**
     * Acepta el texto completo del QR o el código corto (XXXX-XXXX).
     */
    public function validar(string $texto, Centro $centro, ?string $documento = null): QrValidado
    {
        return str_contains($texto, '|')
            ? $this->validarQr(DatosQr::leer($texto), $centro, $documento)
            : $this->validarCodigoCorto($texto, $centro);
    }

    public function validarQr(DatosQr $datos, Centro $centro, ?string $documento = null): QrValidado
    {
        $this->exigirCentroYFecha($datos, $centro);

        $cita = Cita::with(['paciente', 'cupo', 'centro'])->find($datos->citaId);

        if ($cita) {
            $this->exigirCoincidencia($cita, $datos);
            $documento = FirmaQr::documentoDe($cita->paciente);
        } elseif (blank($documento)) {
            throw new QrRequiereDocumento($datos);
        }

        $esperadas = array_map(fn (string $clave) => FirmaQr::firmar($datos, $documento, $clave), $this->claves->paraValidar($centro));

        if (! $this->algunaCoincide($esperadas, $datos->firma)) {
            // Si la cita no es local, lo más probable es un CI mal escrito o de otra persona.
            throw $cita
                ? new QrRechazado('La firma no coincide: el QR fue alterado o no es de este centro.')
                : new QrRequiereDocumento($datos, 'El CI no corresponde a esta cita (o el QR fue alterado). Revisa el carnet y vuelve a escribirlo.');
        }

        $this->exigirNoUsado($datos->citaId, $cita);

        return new QrValidado($datos, FirmaQr::normalizarDocumento($documento), $cita);
    }

    /**
     * El código corto solo sirve para citas que ya están en la base local.
     */
    public function validarCodigoCorto(string $texto, Centro $centro): QrValidado
    {
        $codigo = FirmaQr::normalizarCodigoCorto($texto);

        if ($codigo === null) {
            throw new QrRechazado('El código corto tiene 8 letras y números (XXXX-XXXX).');
        }

        $cita = Cita::with(['paciente', 'cupo', 'centro'])->where('centro_id', $centro->id)->where('codigo_corto', $codigo)->first();

        if (! $cita) {
            throw new QrRechazado('No hay ninguna cita con ese código en este centro. Si el paciente tiene el QR, escanéalo.');
        }

        $datos = FirmaQr::datosDe($cita);
        $this->exigirCentroYFecha($datos, $centro);

        $documento = FirmaQr::documentoDe($cita->paciente);
        $esperados = array_map(fn (string $clave) => FirmaQr::codigoCorto($datos, $documento, $clave), $this->claves->paraValidar($centro));

        if (! $this->algunaCoincide($esperados, $codigo)) {
            throw new QrRechazado('El código no corresponde a los datos de la cita.');
        }

        $this->exigirNoUsado($cita->id, $cita);

        return new QrValidado($datos, $documento, $cita, 'codigo');
    }

    private function exigirCentroYFecha(DatosQr $datos, Centro $centro): void
    {
        if ($datos->centro !== $centro->codigo) {
            throw new QrRechazado("La cita es de otro centro ({$datos->centro}).");
        }

        if ($datos->fecha !== today()->toDateString()) {
            $fecha = CarbonImmutable::parse($datos->fecha)->locale('es')->isoFormat('dddd D [de] MMMM');

            throw new QrRechazado($datos->fecha < today()->toDateString()
                ? "La cita era para el {$fecha}: ya pasó."
                : "La cita es para el {$fecha}, no para hoy.");
        }
    }

    /**
     * Los datos del QR deben ser los de la cita local.
     */
    private function exigirCoincidencia(Cita $cita, DatosQr $datos): void
    {
        $real = FirmaQr::datosDe($cita);

        if ($real->centro !== $datos->centro || $real->fecha !== $datos->fecha || $real->hora !== $datos->hora) {
            throw new QrRechazado('El QR no coincide con la cita registrada: puede haber sido alterado o la cita fue cambiada.');
        }
    }

    private function exigirNoUsado(string $citaId, ?Cita $cita): void
    {
        $usado = QrUsado::find($citaId);

        if ($usado) {
            throw new QrRechazado('Este QR ya fue usado hoy a las '.$usado->usado_en->format('H:i').'.');
        }

        if ($cita && ! in_array($cita->estado, [EstadoCita::Reservada, EstadoCita::Confirmada], true)) {
            throw new QrRechazado(match ($cita->estado) {
                EstadoCita::Cancelada => 'La cita fue cancelada.',
                default => 'Esta cita ya fue usada («'.$cita->estado->etiqueta().'»).',
            });
        }
    }

    /**
     * @param  list<string>  $esperadas
     */
    private function algunaCoincide(array $esperadas, string $recibida): bool
    {
        $coincide = false;
        foreach ($esperadas as $esperada) {
            $coincide = hash_equals($esperada, $recibida) || $coincide;
        }

        return $coincide;
    }
}
