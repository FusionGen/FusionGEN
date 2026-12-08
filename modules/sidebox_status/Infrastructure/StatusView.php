<?php

declare(strict_types=1);

namespace Modules\SideboxStatus\Infrastructure;

use Config\Site;
use FusionGen\Rendering\SmartyRenderer;

final class StatusView
{
    public function __construct(
        private readonly StatusPresenter $presenter,
        private readonly SmartyRenderer $renderer,
    ) {
    }

    public function sidebox(int $placementId): string
    {
        $configuration = $this->configuration();

        return $this->renderer->render($this->views(), 'sidebox.tpl', [
            'autoRefresh' => $configuration['auto_refresh'],
            'refreshInterval' => $configuration['refresh_interval'],
            'refreshUrl' => site_url('sidebox_status/refresh') . '?id=' . $placementId,
            'loading' => (string) lang('SideboxStatus.loading'),
            'unavailable' => (string) lang('SideboxStatus.unavailable'),
        ]);
    }

    public function fragment(): string
    {
        return $this->renderer->render($this->views(), 'fragment.tpl', $this->data());
    }

    /** @return array{realms: list<array<string, mixed>>, realmlist: string} */
    private function data(): array
    {
        return [
            'realms' => $this->presenter->realms(),
            'realmlist' => config(Site::class)->realmlist,
        ];
    }

    /** @return array{auto_refresh: bool, refresh_interval: int} */
    private function configuration(): array
    {
        $configuration = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Status.php';
        $configuration = is_array($configuration) ? $configuration : [];

        return [
            'auto_refresh' => ($configuration['auto_refresh'] ?? true) === true,
            'refresh_interval' => is_int($configuration['refresh_interval'] ?? null)
                ? max(5, min(300, $configuration['refresh_interval']))
                : 30,
        ];
    }

    private function views(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views';
    }
}
