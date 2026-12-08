<?php

declare(strict_types=1);

namespace Modules\SideboxToppvp;

use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxToppvp\Infrastructure\TopPvpConfiguration;
use RuntimeException;

/** Conventional provider discovered automatically for a `toppvp` sidebox row. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        $configuration = module_service('sidebox_toppvp', 'configuration');
        if (!$configuration instanceof TopPvpConfiguration) {
            throw new RuntimeException('Top PvP configuration service is invalid.');
        }

        $rows = [];
        foreach ($configuration->configuredRealms() as $realm) {
            $rows[] = [
                'name' => $realm->name,
                'url' => site_url('sidebox_toppvp/realm/' . $realm->id)
                    . '?placement=' . $sidebox->id,
            ];
        }

        return service('smartyRenderer')->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'realms' => $rows,
                'hasRealms' => $rows !== [],
                'hasMultipleRealms' => count($rows) > 1,
                'realmCount' => count($rows),
                'locale' => service('request')->getLocale(),
                'text' => $this->text(),
            ],
        );
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'noRealms',
            'noStats',
            'kills',
            'previous',
            'next',
            'loading',
            'unavailable',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang(
                    'SideboxToppvp.' . $key,
                ),
                $keys,
            ),
        );
    }
}
