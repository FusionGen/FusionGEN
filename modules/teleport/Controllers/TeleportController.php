<?php

declare(strict_types=1);

namespace Modules\Teleport\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use FusionGen\Wow\CharacterFaction;
use FusionGen\Wow\WowCatalog;
use Modules\Teleport\Domain\TeleportFailure;
use Modules\Teleport\Infrastructure\TeleportLocationRepository;
use Modules\Teleport\Services\TeleportRequestGuard;
use Modules\Teleport\Services\TeleportService;
use Modules\Ucp\Infrastructure\UcpCharacterReader;
use Modules\Ucp\Services\UcpPageRenderer;
use Psr\Log\LoggerInterface;

final class TeleportController extends Controller
{
    private UcpCharacterReader $characters;
    private IdentityService $identity;
    private TeleportLocationRepository $locations;
    private UcpPageRenderer $pages;
    private TeleportRequestGuard $requests;
    private TeleportService $teleport;
    private WowCatalog $wow;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->identity = service('identity');
        $this->locations = module_service('teleport', 'locations');
        $this->requests = module_service('teleport', 'requests');
        $this->teleport = module_service('teleport', 'teleport');
        $this->characters = module_service('ucp', 'characters');
        $this->pages = module_service('ucp', 'pages');
        $this->wow = service('wowCatalog');
    }

    public function index(): string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return '';
        }
        $characters = $this->decorateCharacters($this->characters->forAccount($principal->accountId));
        $locations = array_map(
            fn (array $location): array => $this->decorateLocation($location),
            $this->locations->all($this->request->getLocale()),
        );
        $locationSections = $this->groupLocations($locations);
        $points = $this->locations->points($principal->accountId);

        return $this->pages->renderModule(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'teleport.tpl',
            (string) lang('Teleport.title'),
            'teleport',
            $this->request->getLocale(),
            [
                'characters' => $characters,
                'locationSections' => $locationSections,
                'hasCharacters' => $characters !== [],
                'hasLocations' => $locationSections !== [],
                'points' => $points,
                'submitUrl' => site_url('teleport/submit'),
                'requestKey' => $this->requests->issue(),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->text(),
            ],
            ['css/teleport.css'],
            'js/teleport.js',
        );
    }

    public function submit(): ResponseInterface
    {
        $input = [
            'location_id' => (string) $this->request->getPost('location_id'),
            'guid' => (string) $this->request->getPost('guid'),
            'request_key' => (string) $this->request->getPost('request_key'),
        ];
        if (!$this->validateData($input, [
            'location_id' => 'required|is_natural_no_zero',
            'guid' => 'required|is_natural_no_zero',
            'request_key' => 'required|exact_length[64]|alpha_numeric',
        ]) || !$this->requests->consume($input['request_key'])) {
            return $this->failure('invalidRequest', 409);
        }
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->failure('invalidRequest', 403);
        }

        try {
            $result = $this->teleport->execute(
                $principal->accountId,
                (int) $input['location_id'],
                (int) $input['guid'],
                $this->request->getLocale(),
            );
            $this->characters->invalidate($principal->accountId);
            Events::trigger(
                'teleport.completed',
                $principal,
                $result,
                (int) $input['location_id'],
                (int) $input['guid'],
            );

            return $this->response->setJSON([
                'ok' => true,
                'message' => (string) lang('Teleport.teleported', [$result['character'], $result['location']]),
                'vp' => $result['vp'],
                'dp' => $result['dp'],
                'gold' => $result['gold'],
                'requestKey' => $this->requests->issue(),
                'csrf' => csrf_hash(),
            ]);
        } catch (TeleportFailure $failure) {
            return $this->failure($failure->reason->value, 422);
        }
    }

    /** @param list<array<string, mixed>> $realms @return list<array<string, mixed>> */
    private function decorateCharacters(array $realms): array
    {
        return array_map(function (array $realm): array {
            $realmId = (int) ($realm['realmId'] ?? 0);
            $characters = is_array($realm['characters'] ?? null)
                ? $realm['characters']
                : [];
            $realm['characters'] = array_map(function (array $character) use ($realmId): array {
                $race = (int) ($character['race'] ?? 0);
                $class = (int) ($character['class'] ?? 0);
                $guid = (int) ($character['guid'] ?? 0);

                return $character + [
                    'raceName' => $this->wow->race($race),
                    'className' => $this->wow->characterClass($class),
                    'classId' => $class,
                    'zoneName' => $this->wow->zone((int) ($character['zone'] ?? 0)),
                    'faction' => CharacterFaction::forRace($race),
                    'gold' => intdiv(max(0, (int) ($character['money'] ?? 0)), 10_000),
                    'tooltipUrl' => $guid > 0
                        ? site_url(
                            'character-tooltip/' . $realmId . '/' . $guid,
                        )
                        : '',
                ];
            }, $characters);

            return $realm;
        }, $realms);
    }

    /** @param array<string, mixed> $location @return array<string, mixed> */
    private function decorateLocation(array $location): array
    {
        $location['requiredLevel'] = max(0, (int) ($location['required_level'] ?? 0));
        if ((int) $location['vpCost'] > 0) {
            return $location + ['currency' => 'vp', 'cost' => (int) $location['vpCost']];
        }
        if ((int) $location['dpCost'] > 0) {
            return $location + ['currency' => 'dp', 'cost' => (int) $location['dpCost']];
        }
        if ((int) $location['goldCost'] > 0) {
            return $location + ['currency' => 'gold', 'cost' => (int) $location['goldCost']];
        }

        return $location + ['currency' => 'free', 'cost' => 0];
    }

    /**
     * @param list<array<string, mixed>> $locations
     * @return list<array{id: string, label: string, locations: list<array<string, mixed>>}>
     */
    private function groupLocations(array $locations): array
    {
        $sections = [];
        foreach ($locations as $location) {
            $label = trim((string) ($location['section'] ?? ''));
            if ($label === '') {
                $label = (string) lang('Teleport.generalSection');
            }
            $key = mb_strtolower($label);
            if (!isset($sections[$key])) {
                $sections[$key] = [
                    'id' => 'teleport-section-' . count($sections),
                    'label' => $label,
                    'locations' => [],
                ];
            }
            $sections[$key]['locations'][] = $location;
        }

        return array_values($sections);
    }

    private function failure(string $key, int $status): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'ok' => false,
            'message' => (string) lang('Teleport.' . $key),
            'requestKey' => $this->requests->issue(),
            'csrf' => csrf_hash(),
        ]);
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'title', 'intro', 'characters', 'locations', 'selectCharacter', 'selected', 'level', 'zone', 'gold',
            'vp', 'dp', 'free', 'teleport', 'noCharacters', 'noLocations', 'balance', 'actionFailed',
            'mustBeOffline', 'requiredLevel', 'levelTooLow', 'generalSection',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('Teleport.' . $key),
                $keys,
            ),
        );
    }
}
