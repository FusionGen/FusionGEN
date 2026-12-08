<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\SecureHeaders;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Adds application-wide browser hardening to CI4's standard secure headers. */
final class FusionGenSecureHeaders extends SecureHeaders
{
    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null,
    ): ResponseInterface {
        $response = parent::after($request, $response, $arguments);
        $response
            ->setHeader(
                'Permissions-Policy',
                'camera=(), geolocation=(), microphone=(), usb=()',
            )
            ->setHeader('X-DNS-Prefetch-Control', 'off');

        if (ENVIRONMENT === 'production') {
            $response->setHeader(
                'Strict-Transport-Security',
                'max-age=31536000',
            );
        }

        return $response;
    }
}
