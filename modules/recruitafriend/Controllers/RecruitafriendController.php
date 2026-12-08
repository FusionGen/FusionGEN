<?php

declare(strict_types=1);

namespace Modules\Recruitafriend\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use Modules\Recruitafriend\Infrastructure\ReferralRepository;
use Modules\Ucp\Services\UcpPageRenderer;
use Psr\Log\LoggerInterface;

final class RecruitafriendController extends Controller
{
    private IdentityService $identity;
    private ReferralRepository $referrals;
    private UcpPageRenderer $pages;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->identity = service('identity');
        $this->referrals = module_service('recruitafriend', 'referrals');
        $this->pages = module_service('ucp', 'pages');
    }

    public function index(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }

        $recruits = $this->referrals->recruits($principal->accountId);
        $keys = [
            'title', 'intro', 'referralLink', 'copy', 'copied', 'recruits',
            'noRecruits', 'account', 'joined', 'copyFailed',
        ];

        return $this->pages->renderModule(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'index.tpl',
            (string) lang('Recruitafriend.title'),
            'recruitafriend',
            $this->request->getLocale(),
            [
                'referralUrl' => site_url('register') . '?r=' . $principal->accountId,
                'recruits' => $recruits,
                'recruitCount' => count($recruits),
                'text' => array_combine($keys, array_map(
                    static fn (string $key): string => (string) lang('Recruitafriend.' . $key),
                    $keys,
                )),
            ],
            ['css/recruitafriend.css'],
            'js/recruitafriend.js',
        );
    }
}
