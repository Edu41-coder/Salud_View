<?php

namespace Modulos\Citas\Services\Qr;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Dibuja el QR como SVG (no necesita la extensión GD), para incrustarlo en la página.
 */
class ImagenQr
{
    public function svg(string $texto): string
    {
        $opciones = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'connectPaths' => true,
            'drawLightModules' => false,
        ]);

        return (new QRCode($opciones))->render($texto);
    }
}
