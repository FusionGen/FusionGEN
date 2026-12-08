<?php

declare(strict_types=1);

namespace Modules\Levelup\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Wow\WowCatalog;
use Modules\Levelup\Domain\LevelupFailure;
use Modules\Levelup\Infrastructure\LevelupConfiguration;
use Modules\Levelup\Services\LevelupRequestGuard;
use Modules\Levelup\Services\LevelupService;
use Modules\Ucp\Infrastructure\UcpCharacterReader;
use Modules\Ucp\Services\UcpPageRenderer;
use Psr\Log\LoggerInterface;
use Throwable;

final class LevelupController extends Controller
{
    private UcpCharacterReader $characters;
    private LevelupConfiguration $configuration;
    private IdentityService $identity;
    private UcpPageRenderer $pages;
    private RealmRegistry $realms;
    private LevelupRequestGuard $requests;
    private LevelupService $levelup;
    private WowCatalog $wow;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->characters = module_service('ucp', 'characters');
        $this->configuration = module_service('levelup', 'configuration');
        $this->identity = service('identity');
        $this->pages = module_service('ucp', 'pages');
        $this->realms = service('realmRegistry');
        $this->requests = module_service('levelup', 'requests');
        $this->levelup = module_service('levelup', 'levelup');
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
            'levelup.tpl',
            $this->text('title'),
            'levelup',
            $this->request->getLocale(),
            [
                'realms' => $realms,
                'hasCharacters' => $realms !== [],
                'balance' => $this->levelup->balance($principal->accountId),
                'submitUrl' => site_url('levelup/submit'),
                'requestKey' => $this->requests->issue(),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->texts(),
            ],
            ['css/levelup.css'],
            'js/levelup.js',
        );
    }

    public function submit(): ResponseInterface
    {
        $input = [
            'realm_id' => (string) $this->request->getPost('realm_id'),
            'guid' => (string) $this->request->getPost('guid'),
            'target_level' => (string) $this->request->getPost('target_level'),
            'request_key' => (string) $this->request->getPost('request_key'),
        ];
        if (!$this->validateData($input, [
            'realm_id' => 'required|is_natural_no_zero|max_length[10]',
            'guid' => 'required|is_natural_no_zero|max_length[20]',
            'target_level' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[255]',
            'request_key' => 'required|exact_length[64]|alpha_numeric',
        ]) || !$this->requests->consume($input['request_key'])) {
            return $this->failure('invalidRequest', 409);
        }
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->failure('invalidRequest', 403);
        }

        try {
            $result = $this->levelup->execute(
                $principal->accountId,
                (int) $input['realm_id'],
                (int) $input['guid'],
                (int) $input['target_level'],
            );
            $this->characters->invalidate($principal->accountId);
            Events::trigger('levelup.completed', $principal, $result);

            return $this->response
                ->setHeader('Cache-Control', 'no-store, private')
                ->setJSON([
                    'ok' => true,
                    'message' => $this->text('completed', [$result['character'], $result['level']]),
                    'level' => $result['level'],
                    'dp' => $result['dp'],
                    'requestKey' => $this->requests->issue(),
                    'csrf' => csrf_hash(),
                ]);
        } catch (LevelupFailure $failure) {
            return $this->failure($failure->reason->value, 422);
        }
    }

    /**
     * @param list<array{realmId: int, realmName: string, characters: list<array<string, mixed>>}> $groups
     * @return list<array{realmId: int, realmName: string, characters: list<array<string, mixed>>}>
     */
    private function decorateCharacters(array $groups): array
    {
        try {
            $descriptors = [];
            foreach ($this->realms->all() as $realm) {
                $descriptors[$realm->id] = $realm;
            }
        } catch (Throwable $exception) {
            log_message('error', 'Levelup could not decorate realm characters: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        $result = [];
        foreach ($groups as $group) {
            $realmId = (int) $group['realmId'];
            $realm = $descriptors[$realmId] ?? null;
            if ($realm === null) {
                continue;
            }
            $characters = [];
            foreach ($group['characters'] as $character) {
                $class = (int) ($character['class'] ?? 0);
                $guid = (int) ($character['guid'] ?? 0);
                $level = max(1, (int) ($character['level'] ?? 1));
                $plans = $this->configuration->plansFor($level, $realm->expansion);
                $characters[] = $character + [
                    'raceName' => $this->wow->race((int) ($character['race'] ?? 0)),
                    'className' => $this->wow->characterClass($class),
                    'classId' => $class,
                    'zoneName' => $this->wow->zone((int) ($character['zone'] ?? 0)),
                    'plans' => $plans,
                    'hasPlans' => $plans !== [],
                    'tooltipUrl' => $guid > 0
                        ? site_url('character-tooltip/' . $realmId . '/' . $guid)
                        : '',
                ];
            }
            $result[] = array_replace($group, ['characters' => $characters]);
        }

        return $result;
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
            'donationPoints',
            'characters',
            'level',
            'zone',
            'targetLevel',
            'price',
            'online',
            'offline',
            'mustBeOffline',
            'maximumReached',
            'purchase',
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
        return (string) lang('Levelup.' . $key, $arguments);
    }
}
