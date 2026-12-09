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
    /**
     * @param  array<string, int>  $atributos  Posición y tamaño, para incrustarlo dentro de otro SVG.
     */
    public function svg(string $texto, array $atributos = []): string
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

        $svg = (new QRCode($opciones))->render($texto);

        if ($atributos === []) {
            return $svg;
        }

        $extra = collect($atributos)->map(fn (int $valor, string $nombre) => $nombre.'="'.$valor.'"')->implode(' ');

        return preg_replace('/^<svg /', '<svg '.$extra.' ', $svg, 1);
    }
}
