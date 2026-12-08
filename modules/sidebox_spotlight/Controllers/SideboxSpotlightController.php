<?php

declare(strict_types=1);

namespace Modules\SideboxSpotlight\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Modules\Routes\AutoRouteController;
use FusionGen\Sideboxes\SideboxRenderer;
use Modules\SideboxSpotlight\Sidebox;
use Throwable;

/** Serves this module's localized spotlight fragment. */
final class SideboxSpotlightController extends Controller implements AutoRouteController
{
    public function getContent(): ResponseInterface
    {
        $input = ['id' => (string) $this->request->getGet('id')];
        if (!$this->validateData($input, [
            'id' => 'required|is_natural_no_zero|less_than_equal_to[2147483647]',
        ])) {
            return $this->response->setStatusCode(400);
        }
        $sideboxes = service('sideboxRenderer');
        if (
            !$sideboxes instanceof SideboxRenderer
            || !$sideboxes->canViewPlacement(
                (int) $input['id'],
                'spotlight',
                $this->request->getLocale(),
            )
        ) {
            return $this->response->setStatusCode(404);
        }

        try {
            $content = (new Sidebox())->content(
                (int) $input['id'],
                $this->request->getLocale(),
            );
        } catch (Throwable $exception) {
            log_message('error', 'Spotlight sidebox fragment failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response->setStatusCode(503);
        }

        return $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Vary', 'Cookie, Accept-Language')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setContentType('text/html', 'UTF-8')
            ->setBody($content);
    }
}
