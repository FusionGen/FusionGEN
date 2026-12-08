<?php

namespace Modules\PvpStatistics\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Realms\RealmStatusReader;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use FusionGen\Wow\CharacterFaction;
use Modules\PvpStatistics\Infrastructure\PvpStatisticsRepository;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class PvpStatisticsController extends Controller
{
    private RealmRegistry $realms;
    private RealmStatusReader $realmStatus;
    private PvpStatisticsRepository $statistics;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->realms = service('realmRegistry');
        $this->realmStatus = service('realmStatusReader');
        $this->statistics = module_service('pvp_statistics', 'statistics');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function index(?int $realmId = null): string
    {
        $realms = $this->realms->all();
        $selected = $this->selectRealm($realms, $realmId);
        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'index.tpl', [
            'realms' => array_map(fn (RealmDescriptor $realm): array => [
                'id' => $realm->id,
                'name' => $realm->name,
                'url' => site_url('pvp_statistics/' . $realm->id),
                'dataUrl' => site_url('pvp_statistics/data/' . $realm->id),
                'selected' => $selected?->id === $realm->id,
            ], $realms),
            'hasRealms' => $realms !== [],
            'selectedRealm' => $selected?->id,
            'dataUrl' => $selected === null
                ? ''
                : site_url('pvp_statistics/data/' . $selected->id),
            'text' => $this->text(),
        ]);

        return $this->theme->render(
            $content,
            (string) lang('PvpStatistics.title'),
            $this->request->getLocale(),
            scripts: 'js/pvp-statistics.js',
        );
    }

    public function data(int $realmId): ResponseInterface
    {
        $selected = $this->selectRealm($this->realms->all(), $realmId);
        if ($selected === null) {
            return $this->response
                ->setStatusCode(404)
                ->setBody($this->unavailableFragment());
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($this->renderStatistics($selected));
    }

    private function renderStatistics(RealmDescriptor $selected): string
    {
        $data = [
            'supported' => false,
            'teams2' => [],
            'teams3' => [],
            'teams5' => [],
            'honorableKills' => [],
        ];
        $unavailable = false;

        try {
            if ($this->realmStatus->isOnline($selected)) {
                $data = $this->statistics->statistics($selected, ...$this->limits());
            } else {
                $unavailable = true;
            }
        } catch (RuntimeException $exception) {
            log_message('error', 'PvP statistics for realm {realm} are unavailable: {message}', [
                'realm' => $selected->id,
                'message' => $exception->getMessage(),
            ]);
            $unavailable = true;
        }

        $teams2 = $this->presentTeams($data['teams2'], $selected->id);
        $teams3 = $this->presentTeams($data['teams3'], $selected->id);
        $teams5 = $this->presentTeams($data['teams5'], $selected->id);

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'statistics.tpl', [
            'teams2' => $teams2,
            'teams3' => $teams3,
            'teams5' => $teams5,
            'teams2Capabilities' => $this->teamCapabilities($teams2),
            'teams3Capabilities' => $this->teamCapabilities($teams3),
            'teams5Capabilities' => $this->teamCapabilities($teams5),
            'honorableKills' => $this->presentKills($data['honorableKills'], $selected->id),
            'hasTeams2' => $data['teams2'] !== [],
            'hasTeams3' => $data['teams3'] !== [],
            'hasTeams5' => $data['teams5'] !== [],
            'hasHonorableKills' => $data['honorableKills'] !== [],
            'supported' => $data['supported'],
            'unavailable' => $unavailable,
            'locale' => $this->request->getLocale(),
            'text' => $this->text(),
        ]);
    }

    private function unavailableFragment(): string
    {
        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'statistics.tpl', [
            'teams2' => [],
            'teams3' => [],
            'teams5' => [],
            'teams2Capabilities' => ['faction' => false, 'seasonWins' => false],
            'teams3Capabilities' => ['faction' => false, 'seasonWins' => false],
            'teams5Capabilities' => ['faction' => false, 'seasonWins' => false],
            'honorableKills' => [],
            'hasTeams2' => false,
            'hasTeams3' => false,
            'hasTeams5' => false,
            'hasHonorableKills' => false,
            'supported' => false,
            'unavailable' => true,
            'locale' => $this->request->getLocale(),
            'text' => $this->text(),
        ]);
    }

    /** @param list<RealmDescriptor> $realms */
    private function selectRealm(array $realms, ?int $realmId): ?RealmDescriptor
    {
        foreach ($realms as $realm) {
            if ($realmId !== null && $realm->id === $realmId) {
                return $realm;
            }
        }

        return $realmId === null ? ($realms[0] ?? null) : null;
    }

    /** @return array{0: int, 1: int} */
    private function limits(): array
    {
        $configuration = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'PvpStatistics.php';
        $arena = is_array($configuration) ? ($configuration['arena_teams_limit'] ?? null) : null;
        $kills = is_array($configuration) ? ($configuration['hk_players_limit'] ?? null) : null;

        return [
            is_int($arena) && $arena >= 1 && $arena <= 100 ? $arena : 3,
            is_int($kills) && $kills >= 1 && $kills <= 100 ? $kills : 10,
        ];
    }

    /**
     * @param list<array<string, mixed>> $teams
     *
     * @return list<array<string, mixed>>
     */
    private function presentTeams(array $teams, ?int $realmId): array
    {
        foreach ($teams as $teamIndex => $team) {
            $seasonWins = $this->nonNegativeInteger(
                $team['seasonWins'] ?? null,
            );
            $captainRace = $this->nonNegativeInteger(
                $team['captainRace'] ?? null,
            ) ?? 0;
            $faction = CharacterFaction::forRace($captainRace);
            $members = is_array($team['members'] ?? null) ? $team['members'] : [];
            foreach ($members as $memberIndex => $member) {
                $members[$memberIndex]['classId'] = (int) ($member['class'] ?? 0);
                $members[$memberIndex]['url'] = $realmId === null
                    ? '#'
                    : site_url(
                        'character/' . $realmId . '/' . (int) ($member['guid'] ?? 0),
                    );
                $members[$memberIndex]['summary'] = sprintf(
                    (string) lang('PvpStatistics.memberStats'),
                    (int) ($member['games'] ?? 0),
                    (int) ($member['wins'] ?? 0),
                    (int) ($member['rating'] ?? 0),
                );
            }
            $teams[$teamIndex]['members'] = $members;
            $teams[$teamIndex]['seasonWins'] = $seasonWins;
            $teams[$teamIndex]['hasSeasonWins'] = $seasonWins !== null;
            $teams[$teamIndex]['faction'] = match ($faction) {
                1 => (string) lang('PvpStatistics.alliance'),
                2 => (string) lang('PvpStatistics.horde'),
                default => (string) lang('PvpStatistics.unknownFaction'),
            };
            $teams[$teamIndex]['factionClass'] = match ($faction) {
                1 => 'alliance',
                2 => 'horde',
                default => 'unknown',
            };
            $teams[$teamIndex]['hasFaction'] = $faction !== 0;
        }

        return $teams;
    }

    /**
     * @param list<array<string, mixed>> $teams
     * @return array{faction: bool, seasonWins: bool}
     */
    private function teamCapabilities(array $teams): array
    {
        $capabilities = ['faction' => false, 'seasonWins' => false];
        foreach ($teams as $team) {
            $capabilities['faction'] = $capabilities['faction']
                || ($team['hasFaction'] ?? false) === true;
            $capabilities['seasonWins'] = $capabilities['seasonWins']
                || ($team['hasSeasonWins'] ?? false) === true;
        }

        return $capabilities;
    }

    private function nonNegativeInteger(mixed $value): ?int
    {
        if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
            return null;
        }

        $value = (int) $value;

        return $value >= 0 ? $value : null;
    }

    /**
     * @param list<array<string, mixed>> $players
     *
     * @return list<array<string, mixed>>
     */
    private function presentKills(array $players, ?int $realmId): array
    {
        foreach ($players as $index => $player) {
            $players[$index]['rank'] = $index + 1;
            $players[$index]['classId'] = (int) ($player['class'] ?? 0);
            $players[$index]['url'] = $realmId === null
                ? '#'
                : site_url(
                    'character/' . $realmId . '/' . (int) ($player['guid'] ?? 0),
                );
        }

        return $players;
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'title',
            'realm',
            'topKills',
            'arena2',
            'arena3',
            'arena5',
            'rank',
            'character',
            'level',
            'kills',
            'race',
            'class',
            'name',
            'rating',
            'members',
            'faction',
            'seasonWins',
            'alliance',
            'horde',
            'unknownFaction',
            'noKills',
            'no2',
            'no3',
            'no5',
            'noRealms',
            'unavailable',
            'unsupported',
            'loading',
            'loadFailed',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('PvpStatistics.' . $key),
                $keys,
            ),
        );
    }
}
