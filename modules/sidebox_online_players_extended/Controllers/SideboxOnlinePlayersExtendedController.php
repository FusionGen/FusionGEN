<?php

declare(strict_types=1);

namespace Modules\SideboxOnlinePlayersExtended\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Modules\Routes\AutoRouteController;
use FusionGen\Sideboxes\SideboxRenderer;
use Modules\SideboxOnlinePlayersExtended\Infrastructure\ExtendedStatusView;

/** AJAX fragment endpoint automatically available at /sidebox_online_players_extended/fragment. */
final class SideboxOnlinePlayersExtendedController extends Controller implements AutoRouteController
{
    public function getFragment(): ResponseInterface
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
                'online_players_extended',
                $this->request->getLocale(),
            )
        ) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Vary', 'Cookie, Accept-Language')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setContentType('text/html', 'UTF-8')
            ->setBody($this->view()->fragment());
    }

    private function view(): ExtendedStatusView
    {
        return module_service('sidebox_online_players_extended', 'view');
    }
}
