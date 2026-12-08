<?php

namespace Modules\Errors\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Rendering\ErrorPageRenderer;
use Psr\Log\LoggerInterface;

/** Public 404 endpoint for unmatched installed-site routes. */
final class ErrorController extends Controller
{
    private ErrorPageRenderer $pages;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->pages = service('errorPageRenderer');
    }

    public function redirectNotFound(string $message = ''): ResponseInterface
    {
        return $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->redirect(site_url('errors'));
    }

    public function index(): string
    {
        $this->response
            ->setStatusCode(404)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow');

        return $this->pages->render(
            404,
            (string) lang('Error.404Title'),
            (string) lang('Error.lost'),
            (string) lang('Error.404Long'),
            site_url('/'),
            (string) lang('Error.buttonHome'),
            $this->request->getLocale(),
        );
    }
}
