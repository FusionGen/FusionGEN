<?php

declare(strict_types=1);

namespace Modules\Unstuck\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use FusionGen\Wow\WowCatalog;
use Modules\Ucp\Infrastructure\UcpCharacterReader;
use Modules\Ucp\Services\UcpPageRenderer;
use Modules\Unstuck\Domain\UnstuckFailure;
use Modules\Unstuck\Infrastructure\UnstuckConfiguration;
use Modules\Unstuck\Services\UnstuckRequestGuard;
use Modules\Unstuck\Services\UnstuckService;
use Psr\Log\LoggerInterface;

final class UnstuckController extends Controller
{
    private UcpCharacterReader $characters;
    private UnstuckConfiguration $configuration;
    private IdentityService $identity;
    private UcpPageRenderer $pages;
    private UnstuckRequestGuard $requests;
    private UnstuckService $unstuck;
    private WowCatalog $wow;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->characters = module_service('ucp', 'characters');
        $this->configuration = module_service('unstuck', 'configuration');
        $this->identity = service('identity');
        $this->pages = module_service('ucp', 'pages');
        $this->requests = module_service('unstuck', 'requests');
        $this->unstuck = module_service('unstuck', 'unstuck');
        $this->wow = service('wowCatalog');
    }

    public function index(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }
        $realms = $this->decorateCharacters(
            $this->characters->forAccount($principal->accountId),
        );

        return $this->pages->renderModule(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'unstuck.tpl',
            $this->text('title'),
            'unstuck',
            $this->request->getLocale(),
            [
                'realms' => $realms,
                'hasCharacters' => $realms !== [],
                'balance' => $this->unstuck->balance($principal->accountId),
                'price' => $this->configuration->priceVotePoints,
                'submitUrl' => site_url('unstuck/submit'),
                'requestKey' => $this->requests->issue(),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->texts(),
            ],
            ['css/unstuck.css'],
            'js/unstuck.js',
        );
    }

    public function submit(): ResponseInterface
    {
        $input = [
            'realm_id' => (string) $this->request->getPost('realm_id'),
            'guid' => (string) $this->request->getPost('guid'),
            'request_key' => (string) $this->request->getPost('request_key'),
        ];
        if (!$this->validateData($input, [
            'realm_id' => 'required|is_natural_no_zero|max_length[10]',
            'guid' => 'required|is_natural_no_zero|max_length[20]',
            'request_key' => 'required|exact_length[64]|alpha_numeric',
        ]) || !$this->requests->consume($input['request_key'])) {
            return $this->failure('invalidRequest', 409);
        }
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->failure('invalidRequest', 403);
        }

        try {
            $result = $this->unstuck->execute(
                $principal->accountId,
                (int) $input['realm_id'],
                (int) $input['guid'],
            );
            $this->characters->invalidate($principal->accountId);
            Events::trigger('unstuck.completed', $principal, $result);

            return $this->response
                ->setHeader('Cache-Control', 'no-store, private')
                ->setJSON([
                    'ok' => true,
                    'message' => $this->text(
                        $result['revived'] ? 'revivedAndMovedHome' : 'movedHome',
                        [$result['character']],
                    ),
                    'vp' => $result['vp'],
                    'requestKey' => $this->requests->issue(),
                    'csrf' => csrf_hash(),
                ]);
        } catch (UnstuckFailure $failure) {
            return $this->failure($failure->reason->value, 422);
        }
    }

    /**
     * @param list<array{realmId: int, realmName: string, characters: list<array<string, mixed>>}> $realms
     * @return list<array{realmId: int, realmName: string, characters: list<array<string, mixed>>}>
     */
    private function decorateCharacters(array $realms): array
    {
        return array_map(function (array $realm): array {
            $realmId = (int) $realm['realmId'];
            $realm['characters'] = array_map(function (array $character) use ($realmId): array {
                $class = (int) ($character['class'] ?? 0);
                $guid = (int) ($character['guid'] ?? 0);

                return $character + [
                    'raceName' => $this->wow->race((int) ($character['race'] ?? 0)),
                    'className' => $this->wow->characterClass($class),
                    'classId' => $class,
                    'zoneName' => $this->wow->zone((int) ($character['zone'] ?? 0)),
                    'tooltipUrl' => $guid > 0
                        ? site_url('character-tooltip/' . $realmId . '/' . $guid)
                        : '',
                ];
            }, $realm['characters']);

            return $realm;
        }, $realms);
    }

    private function failure(string $key, int $status): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-store, private')
            ->setJSON([
                'ok' => false,
                'message' => $this->text($key),
                'requestKey' => $this->requests->issue(),
                'csrf' => csrf_hash(),
            ]);
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        $keys = [
            'title',
            'intro',
            'votePoints',
            'characters',
            'level',
            'zone',
            'online',
            'offline',
            'mustBeOffline',
            'takeMeHome',
            'freeService',
            'serviceCost',
            'confirm',
            'confirmAction',
            'cancel',
            'noCharacters',
            'actionFailed',
        ];

        return array_combine(
            $keys,
            array_map(fn (string $key): string => $this->text($key), $keys),
        );
    }

    /** @param list<string|int|float> $arguments */
    private function text(string $key, array $arguments = []): string
    {
        return (string) lang('Unstuck.' . $key, $arguments);
    }
}
