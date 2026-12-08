<?php

declare(strict_types=1);

namespace Modules\SideboxTop\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Sideboxes\SideboxRenderer;
use Modules\SideboxTop\Infrastructure\TopConfiguration;
use Modules\SideboxTop\Infrastructure\TopRankingReader;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

/** Supplies one realm's structured rankings to the sidebox shell. */
final class TopController extends Controller
{
    private TopConfiguration $configuration;
    private TopRankingReader $rankings;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $configuration = module_service('sidebox_top', 'configuration');
        $rankings = module_service('sidebox_top', 'rankings');
        if (!$configuration instanceof TopConfiguration || !$rankings instanceof TopRankingReader) {
            throw new RuntimeException('Top ranking module services are invalid.');
        }
        $this->configuration = $configuration;
        $this->rankings = $rankings;
    }

    public function realm(string $realmId): ResponseInterface
    {
        $placement = ['placement' => (string) $this->request->getGet('placement')];
        if (!$this->validateData($placement, [
            'placement' => 'required|is_natural_no_zero|less_than_equal_to[2147483647]',
        ])) {
            return $this->error(400, 'SideboxTop.invalidRealm');
        }
        $sideboxes = service('sideboxRenderer');
        if (
            !$sideboxes instanceof SideboxRenderer
            || !$sideboxes->canViewPlacement(
                (int) $placement['placement'],
                'top',
                $this->request->getLocale(),
            )
        ) {
            return $this->error(404, 'SideboxTop.invalidRealm');
        }

        $id = $this->realmId($realmId);
        if ($id === null) {
            return $this->error(400, 'SideboxTop.invalidRealm');
        }
        $realm = $this->configuration->realm($id);
        if ($realm === null) {
            return $this->error(404, 'SideboxTop.invalidRealm');
        }

        try {
            $rankings = $this->rankings->rankings(
                $realm,
                $this->configuration->playerLimit(),
            );
            $rankings = $this->responseRankings($realm->id, $rankings);
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'Top rankings for realm {realm} are unavailable: {message}',
                ['realm' => $realm->id, 'message' => $exception->getMessage()],
            );

            return $this->error(503, 'SideboxTop.unavailable');
        }

        return $this->response
            ->setHeader('Cache-Control', 'private, max-age=60')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON([
                'status' => 'success',
                'rankings' => $rankings,
            ]);
    }

    /**
     * @param array<string, mixed> $rankings
     * @return array<string, mixed>
     */
    private function responseRankings(int $realmId, array $rankings): array
    {
        $paths = [];
        foreach ($rankings['pvp'] as $players) {
            foreach ($players as $player) {
                $paths[] = 'images/stats/' . $player['race'] . '-' . $player['gender'] . '.gif';
                $paths[] = 'images/stats/' . $player['class'] . '.gif';
            }
        }
        foreach ($rankings['achievements'] as $player) {
            $paths[] = 'images/stats/' . $player['race'] . '-' . $player['gender'] . '.gif';
            $paths[] = 'images/stats/' . $player['class'] . '.gif';
        }
        foreach ($rankings['guilds'] as $guild) {
            if (in_array($guild['faction'], [1, 2], true)) {
                $paths[] = 'images/faction-' . $guild['faction'] . '.jpg';
            }
        }
        $assets = $this->assets()->moduleAssets(
            'sidebox_top',
            array_values(array_unique($paths)),
        );

        foreach ($rankings['pvp'] as $period => $players) {
            $rankings['pvp'][$period] = $this->playerResponse($realmId, $players, $assets);
        }
        $rankings['achievements'] = $this->playerResponse(
            $realmId,
            $rankings['achievements'],
            $assets,
        );
        foreach ($rankings['guilds'] as $index => $guild) {
            $factionPath = 'images/faction-' . $guild['faction'] . '.jpg';
            $rankings['guilds'][$index] = [
                'rank' => $index + 1,
                'name' => $guild['name'],
                'leaderName' => $guild['leaderName'],
                'leaderUrl' => site_url('character/' . $realmId . '/' . $guild['leaderGuid']),
                'leaderGuid' => $guild['leaderGuid'],
                'realmId' => $realmId,
                'factionIcon' => $assets[$factionPath] ?? '',
                'score' => $guild['score'],
            ];
        }

        return $rankings;
    }

    /**
     * @param list<array<string, int|string>> $players
     * @param array<string, string> $assets
     * @return list<array<string, int|string>>
     */
    private function playerResponse(int $realmId, array $players, array $assets): array
    {
        $response = [];
        foreach ($players as $index => $player) {
            $racePath = 'images/stats/' . $player['race'] . '-' . $player['gender'] . '.gif';
            $classPath = 'images/stats/' . $player['class'] . '.gif';
            $response[] = [
                'rank' => $index + 1,
                'name' => $player['name'],
                'guild' => $player['guild'],
                'level' => $player['level'],
                'classId' => $player['class'],
                'score' => $player['score'],
                'url' => site_url('character/' . $realmId . '/' . $player['guid']),
                'guid' => $player['guid'],
                'realmId' => $realmId,
                'raceIcon' => $assets[$racePath] ?? '',
                'classIcon' => $assets[$classPath] ?? '',
            ];
        }

        return $response;
    }

    private function assets(): AssetUrlGenerator
    {
        return service('assetUrlGenerator');
    }

    private function error(int $statusCode, string $languageKey): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON([
                'status' => 'error',
                'error' => (string) lang($languageKey),
            ]);
    }

    private function realmId(string $value): ?int
    {
        if ($value === '' || strlen($value) > 10 || !ctype_digit($value)) {
            return null;
        }
        $value = (int) $value;

        return $value > 0 && $value <= 4_294_967_295 ? $value : null;
    }
}
