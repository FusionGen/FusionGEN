<?php

declare(strict_types=1);

namespace Modules\SideboxVisitors\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Modules\Routes\AutoRouteController;
use FusionGen\Sideboxes\SideboxRenderer;

/** AJAX fragment automatically exposed as /sidebox_visitors/status. */
final class SideboxVisitorsController extends Controller implements AutoRouteController
{
    public function getStatus(): ResponseInterface
    {
        $input = [
            'id' => (string) $this->request->getGet('id'),
            'details' => (string) ($this->request->getGet('details') ?? '0'),
        ];
        if (!$this->validateData($input, [
            'id' => 'required|is_natural_no_zero|less_than_equal_to[2147483647]',
            'details' => 'required|in_list[0,1]',
        ])) {
            return $this->response->setStatusCode(400);
        }
        $sideboxes = service('sideboxRenderer');
        if (
            !$sideboxes instanceof SideboxRenderer
            || !$sideboxes->canViewPlacement(
                (int) $input['id'],
                'visitors',
                $this->request->getLocale(),
            )
        ) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('Vary', 'Cookie, Accept-Language')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setContentType('text/html', 'UTF-8')
            ->setBody(module_service('sidebox_visitors', 'view')->fragment($input['details'] === '1'));
    }
}
