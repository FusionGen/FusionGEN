<?php

declare(strict_types=1);

namespace Modules\SideboxOnlinePlayersExtended\Infrastructure;

use Config\Site;
use FusionGen\Rendering\SmartyRenderer;

/** Renders the initial sidebox and its later AJAX fragments from the same view data. */
final class ExtendedStatusView
{
    public function __construct(
        private readonly ExtendedStatusPresenter $presenter,
        private readonly SmartyRenderer $renderer,
    ) {
    }

    public function sidebox(int $placementId): string
    {
        $configuration = $this->configuration();

        return $this->renderer->render($this->views(), 'sidebox.tpl', [
            'autoRefresh' => $configuration['auto_refresh'],
            'refreshInterval' => $configuration['refresh_interval'],
            'refreshUrl' => site_url('sidebox_online_players_extended/fragment')
                . '?id=' . $placementId,
            'barHeight' => $configuration['bar_height'],
            'loading' => (string) lang('SideboxOnlinePlayersExtended.loading'),
            'unavailable' => (string) lang('SideboxOnlinePlayersExtended.unavailable'),
        ]);
    }

    public function fragment(): string
    {
        return $this->renderer->render($this->views(), 'fragment.tpl', $this->data());
    }

    /** @return array<string, mixed> */
    private function data(): array
    {
        $configuration = $this->configuration();
        $status = $this->presenter->status();

        return $status + [
            'hasRealms' => $status['realms'] !== [],
            'barHeight' => $configuration['bar_height'],
            'realmlist' => config(Site::class)->realmlist,
        ];
    }

    /** @return array{bar_height: int, auto_refresh: bool, refresh_interval: int} */
    private function configuration(): array
    {
        $configuration = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'OnlinePlayers.php';
        $configuration = is_array($configuration) ? $configuration : [];

        return [
            'bar_height' => $this->integer($configuration['bar_height'] ?? null, 20, 8, 100),
            'auto_refresh' => ($configuration['auto_refresh'] ?? true) === true,
            'refresh_interval' => $this->integer($configuration['refresh_interval'] ?? null, 20, 5, 300),
        ];
    }

    private function integer(mixed $value, int $default, int $minimum, int $maximum): int
    {
        return is_int($value) ? max($minimum, min($maximum, $value)) : $default;
    }

    private function views(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views';
    }
}
