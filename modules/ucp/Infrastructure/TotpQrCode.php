<?php

declare(strict_types=1);

namespace Modules\Ucp\Infrastructure;

use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use RuntimeException;

/** Generates a local, inert SVG QR code for a bounded otpauth URI. */
final class TotpQrCode
{
    public function render(string $uri): string
    {
        if (
            strlen($uri) > 1_024
            || !str_starts_with($uri, 'otpauth://totp/')
            || preg_match('/[\x00-\x1F\x7F]/', $uri)
        ) {
            throw new RuntimeException('The TOTP provisioning URI is invalid.');
        }

        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'addQuietzone' => true,
            'eccLevel' => 'M',
            'scale' => 6,
        ]);
        $svg = (new QRCode($options))->render($uri);
        if (
            !is_string($svg)
            || strlen($svg) > 250_000
            || !str_starts_with(ltrim($svg), '<svg')
            || preg_match('/<script\b|\bon[a-z]+\s*=|javascript:/i', $svg)
        ) {
            throw new RuntimeException('The generated TOTP QR code is invalid.');
        }

        return $svg;
    }
}
