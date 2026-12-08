<?php

namespace FusionGen\Authentication;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Rendering\ErrorPageRenderer;

/** Produces consistent browser and AJAX responses for anonymous access. */
final class AuthenticationRequiredResponder
{
    public function __construct(private readonly ErrorPageRenderer $pages)
    {
    }

    public function respond(RequestInterface $request): ResponseInterface
    {
        $response = service('response')
            ->setStatusCode(401)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0');
        if (
            strtolower($request->getHeaderLine('X-Requested-With'))
            === 'xmlhttprequest'
        ) {
            return $response->setJSON([
                'status' => 'error',
                'errors' => [
                    'authentication' => (string) lang('Error.loginRequiredMessage'),
                ],
                'redirect' => site_url('login'),
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $response->setBody($this->pages->render(
            401,
            (string) lang('Error.loginRequiredTitle'),
            (string) lang('Error.loginRequiredHeadline'),
            (string) lang('Error.loginRequiredMessage'),
            site_url('login'),
            (string) lang('Error.buttonLogin'),
            $request->getLocale(),
        ));
    }
}
