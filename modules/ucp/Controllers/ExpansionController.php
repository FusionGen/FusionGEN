<?php

namespace Modules\Ucp\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Site;
use FusionGen\Audit\AccountActivityEvent;
use FusionGen\Audit\AccountActivityLogger;
use FusionGen\Identity\IdentityService;
use Modules\Ucp\Infrastructure\UcpAccountRepository;
use Modules\Ucp\Services\UcpPageRenderer;
use Modules\Ucp\Services\UcpService;
use Psr\Log\LoggerInterface;

final class ExpansionController extends Controller
{
    private IdentityService $identity;
    private UcpAccountRepository $accounts;
    private UcpPageRenderer $pages;
    private UcpService $ucp;
    private Site $site;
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
        $this->accounts = module_service('ucp', 'accounts');
        $this->pages = module_service('ucp', 'pages');
        $this->ucp = module_service('ucp', 'ucp');
        $this->site = config(Site::class);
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

        $names = lang('WowExpansions.names');
        $names = is_array($names) ? $names : [];
        $expansions = [];
        for ($id = 0; $id <= $this->site->maxExpansion; ++$id) {
            $expansions[] = [
                'id' => $id,
                'name' => is_string($names[$id] ?? null)
                    ? $names[$id]
                    : (string) $id,
                'selected' => $id === (int) ($account['expansion'] ?? 0),
            ];
        }

        return $this->pages->render(
            'expansion.tpl',
            (string) lang('Ucp.changeExpansion'),
            'expansion',
            $this->request->getLocale(),
            [
                'expansions' => $expansions,
                'action' => site_url('ucp/expansion'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'message' => (string) service('session')->getFlashdata(
                    'ucp.message',
                ),
                'text' => [
                    'changeExpansion' => (string) lang('Ucp.changeExpansion'),
                    'expansionHelp' => (string) lang('Ucp.expansionHelp'),
                    'save' => (string) lang('Ucp.save'),
                ],
            ],
        );
    }

    public function update(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }

        $input = ['expansion' => $this->request->getPost('expansion')];
        if (!$this->validateData($input, [
            'expansion' => 'required|integer|greater_than_equal_to[0]'
                . '|less_than_equal_to[' . $this->site->maxExpansion . ']',
        ])) {
            return $this->failure(422, 'Ucp.invalidExpansion');
        }
        if (!$this->ucp->changeExpansion(
            $principal->accountId,
            (int) $input['expansion'],
        )) {
            return $this->failure(503, 'Ucp.unavailable');
        }

        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::ExpansionChanged,
            $this->request->getIPAddress(),
        );

        service('session')->setFlashdata(
            'ucp.message',
            (string) lang('Ucp.changesSaved'),
        );
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => 'success',
                'message' => (string) lang('Ucp.changesSaved'),
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response->redirect(site_url('ucp/expansion'));
    }

    private function failure(int $status, string $key): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'status' => 'error',
                'message' => (string) lang($key),
                'csrfHash' => csrf_hash(),
            ]);
        }

        service('session')->setFlashdata(
            'ucp.message',
            (string) lang($key),
        );

        return $this->response->redirect(site_url('ucp/expansion'));
    }
}
