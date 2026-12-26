<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QROutputInterface;

/**
 * Generator QR code lokal (tanpa layanan eksternal) memakai chillerlan/php-qrcode.
 */
class QrCodeService
{
    public function svg(string $text, int $scale = 5): string
    {
        $options = new QROptions;
        $options->outputType = QROutputInterface::MARKUP_SVG;
        $options->outputBase64 = false;
        $options->scale = max(1, $scale);
        $options->drawLightModules = true;
        $options->addQuietzone = true;

        return (string) (new QRCode($options))->render($text);
    }

    public function svgDataUri(string $text, int $scale = 5): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($text, $scale));
    }
}
