<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class ItemQr
{
    public static function svg(string $payload): string
    {
        $renderer = new ImageRenderer(new RendererStyle(256, 4), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($payload, 'UTF-8');
    }
}
