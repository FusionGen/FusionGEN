<?php

namespace Modules\Ucp\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Audit\AccountActivityEvent;
use FusionGen\Audit\AccountActivityLogger;
use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use Modules\Ucp\Infrastructure\AvatarRepository;
use Modules\Ucp\Infrastructure\UcpAccountRepository;
use Modules\Ucp\Services\UcpPageRenderer;
use Psr\Log\LoggerInterface;

final class AvatarController extends Controller
{
    private IdentityService $identity;
    private AuthorizationService $authorization;
    private AvatarRepository $avatars;
    private UcpAccountRepository $accounts;
    private UcpPageRenderer $pages;
    private AccountActivityLogger $activity;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache');
        $this->identity = service('identity');
        $this->authorization = service('authorization');
        $this->avatars = module_service('ucp', 'avatars');
        $this->accounts = module_service('ucp', 'accounts');
        $this->pages = module_service('ucp', 'pages');
        $this->activity = service('accountActivityLogger');
    }

    public function index(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }
        $account = $this->accounts->overview($principal->accountId);
        if ($account === null) {
            return $this->response
                ->setStatusCode(503)
                ->setBody((string) lang('Ucp.unavailable'));
        }

        $allowStaff = $this->allowStaff();
        $playerAvatars = [];
        $staffAvatars = [];
        foreach ($this->avatars->available($allowStaff) as $avatar) {
            $view = $avatar + [
                'url' => $this->pages->avatarUrl($avatar['name']),
                'selected' => $avatar['id']
                    === (int) ($account['avatar_id'] ?? 0),
            ];
            if ($avatar['staff']) {
                $staffAvatars[] = $view;
            } else {
                $playerAvatars[] = $view;
            }
        }

        return $this->pages->render(
            'avatar.tpl',
            (string) lang('Ucp.changeAvatar'),
            'avatar',
            $this->request->getLocale(),
            [
                'playerAvatars' => $playerAvatars,
                'staffAvatars' => $staffAvatars,
                'changeUrl' => site_url('ucp/avatar'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'message' => (string) service('session')->getFlashdata(
                    'ucp.message',
                ),
                'text' => [
                    'playerAvatars' => (string) lang('Ucp.playerAvatars'),
                    'staffAvatars' => (string) lang('Ucp.staffAvatars'),
                    'changeAvatar' => (string) lang('Ucp.changeAvatar'),
                    'changesSaved' => (string) lang('Ucp.changesSaved'),
                    'avatarInvalid' => (string) lang('Ucp.avatarInvalid'),
                    'unavailable' => (string) lang('Ucp.unavailable'),
                ],
            ],
            'js/avatar.js',
            ['css/avatar.css'],
        );
    }

    public function change(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }

        $input = ['avatar_id' => $this->request->getPost('avatar_id')];
        if (!$this->validateData($input, [
            'avatar_id' => 'required|integer|greater_than[0]',
        ])) {
            return $this->result(false);
        }

        $saved = $this->avatars->select(
            $principal->accountId,
            (int) $input['avatar_id'],
            $this->allowStaff(),
        );
        if ($saved) {
            $this->activity->record(
                $principal->accountId,
                AccountActivityEvent::AvatarChanged,
                $this->request->getIPAddress(),
            );
        }

        return $this->result($saved);
    }

    private function allowStaff(): bool
    {
        return $this->authorization->isGranted(
            new Permission('ucp', 'use_staff_avatars'),
        );
    }

    private function result(bool $saved): ResponseInterface
    {
        $message = (string) lang(
            $saved ? 'Ucp.changesSaved' : 'Ucp.avatarInvalid',
        );
        if (!$this->request->isAJAX()) {
            service('session')->setFlashdata('ucp.message', $message);

            return $this->response->redirect(site_url('ucp/avatar'));
        }

        return $this->response
            ->setStatusCode($saved ? 200 : 422)
            ->setJSON([
                'status' => $saved ? 'success' : 'error',
                'message' => $message,
                'csrfHash' => csrf_hash(),
            ]);
    }
}
