<?php

namespace FusionGen\Authorization;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Rendering\ErrorPageRenderer;

/** Produces translated browser and AJAX responses for denied permissions. */
final class AuthorizationDeniedResponder
{
    public function __construct(private readonly ErrorPageRenderer $pages)
    {
    }

    public function respond(RequestInterface $request): ResponseInterface
    {
        $message = (string) lang('Error.permissionDeniedMessage');
        $response = service('response')
            ->setStatusCode(403)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0');
        if (
            strtolower($request->getHeaderLine('X-Requested-With'))
            === 'xmlhttprequest'
        ) {
            return $response->setJSON([
                'status' => 'error',
                'errors' => ['permission' => $message],
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $response->setBody($this->pages->render(
            403,
            (string) lang('Error.permissionDeniedTitle'),
            (string) lang('Error.permissionDeniedHeadline'),
            $message,
            site_url('/'),
            (string) lang('Error.buttonHome'),
            $request->getLocale(),
        ));
    }
}
