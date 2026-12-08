<?php

declare(strict_types=1);

namespace Modules\SideboxTop;

use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxTop\Infrastructure\TopConfiguration;
use RuntimeException;

/** Renders the fast shell; realm rankings are loaded only when requested. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        $configuration = module_service('sidebox_top', 'configuration');
        if (!$configuration instanceof TopConfiguration) {
            throw new RuntimeException('Top ranking configuration service is invalid.');
        }

        $realms = array_map(
            static fn ($realm): array => [
                'id' => $realm->id,
                'name' => $realm->name,
                'url' => site_url('sidebox_top/realm/' . $realm->id)
                    . '?placement=' . $sidebox->id,
            ],
            $configuration->configuredRealms(),
        );

        return service('smartyRenderer')->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'instanceId' => 'sidebox-top-' . $sidebox->id,
                'realms' => $realms,
                'hasRealms' => $realms !== [],
                'hasMultipleRealms' => count($realms) > 1,
                'text' => $this->text(),
            ],
        );
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'noRealms',
            'loading',
            'unavailable',
            'pvp',
            'achievements',
            'guilds',
            'todayKills',
            'yesterdayKills',
            'totalKills',
            'kills',
            'points',
            'level',
            'leader',
            'noPlayers',
            'noGuilds',
            'chooseRealm',
            'chooseRanking',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('SideboxTop.' . $key),
                $keys,
            ),
        );
    }
}
