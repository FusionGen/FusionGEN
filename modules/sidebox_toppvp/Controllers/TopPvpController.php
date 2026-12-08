<?php

declare(strict_types=1);

namespace Modules\SideboxToppvp\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Realms\HonorableKillReader;
use FusionGen\Sideboxes\SideboxRenderer;
use Modules\SideboxToppvp\Infrastructure\TopPvpConfiguration;
use Psr\Log\LoggerInterface;
use RuntimeException;

/** Supplies one configured realm leaderboard without delaying the page shell. */
final class TopPvpController extends Controller
{
    private TopPvpConfiguration $configuration;
    private HonorableKillReader $players;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $configuration = module_service('sidebox_toppvp', 'configuration');
        if (!$configuration instanceof TopPvpConfiguration) {
            throw new RuntimeException('Top PvP configuration service is invalid.');
        }
        $this->configuration = $configuration;
        $this->players = service('honorableKillReader');
    }

    public function realm(string $realmId): ResponseInterface
    {
        $placement = ['placement' => (string) $this->request->getGet('placement')];
        if (!$this->validateData($placement, [
            'placement' => 'required|is_natural_no_zero|less_than_equal_to[2147483647]',
        ])) {
            return $this->error(400, 'SideboxToppvp.invalidRealm');
        }
        $sideboxes = service('sideboxRenderer');
        if (
            !$sideboxes instanceof SideboxRenderer
            || !$sideboxes->canViewPlacement(
                (int) $placement['placement'],
                'toppvp',
                $this->request->getLocale(),
            )
        ) {
            return $this->error(404, 'SideboxToppvp.invalidRealm');
        }

        $id = $this->realmId($realmId);
        if ($id === null) {
            return $this->error(400, 'SideboxToppvp.invalidRealm');
        }
        $realm = $this->configuration->realm($id);
        if ($realm === null) {
            return $this->error(404, 'SideboxToppvp.invalidRealm');
        }

        try {
            $players = $this->players->topPlayers(
                $realm,
                $this->configuration->playerLimit(),
            );
        } catch (RuntimeException $exception) {
            log_message(
                'warning',
                'Top PvP realm {realm} is unavailable: {message}',
                ['realm' => $realm->id, 'message' => $exception->getMessage()],
            );

            return $this->error(503, 'SideboxToppvp.unavailable');
        }

        $responsePlayers = [];
        foreach ($players as $index => $player) {
            $responsePlayers[] = [
                'rank' => $index + 1,
                'name' => $player['name'],
                'classId' => $player['class'],
                'kills' => $player['kills'],
                'url' => site_url(
                    'character/' . $realm->id . '/' . $player['guid'],
                ),
            ];
        }

        return $this->response
            ->setHeader('Cache-Control', 'private, max-age=30')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON([
                'status' => 'success',
                'players' => $responsePlayers,
            ]);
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
