<?php

namespace App\Services;

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** QR codes for printed material. */
class Share
{
    public function svg(string $url, int $size = 240): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd)))->writeString($url);

        // Without the XML declaration it can be placed inside a page.
        return trim(preg_replace('/^<\?xml[^>]*>\s*/', '', $svg));
    }

    public function png(string $url, int $size = 1200): string
    {
        return (new Writer(new GDLibRenderer($size, 2)))->writeString($url);
    }
}
