<?php

declare(strict_types=1);

namespace Modules\SideboxTopvoters;

use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxTopvoters\Infrastructure\TopVoterConfiguration;
use Modules\SideboxTopvoters\Infrastructure\TopVoterRepository;
use RuntimeException;

/** Renders the current week's cached top voters. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        return service('smartyRenderer')->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'contentUrl' => site_url('sidebox_topvoters/content') . '?id=' . $sidebox->id,
                'loading' => (string) lang('SideboxTopvoters.loading'),
                'unavailable' => (string) lang('SideboxTopvoters.unavailable'),
            ],
        );
    }

    public function content(): string
    {
        $repository = module_service('sidebox_topvoters', 'repository');
        if (!$repository instanceof TopVoterRepository) {
            throw new RuntimeException('Top voter repository service is invalid.');
        }
        $configuration = module_service('sidebox_topvoters', 'configuration');
        if (!$configuration instanceof TopVoterConfiguration) {
            throw new RuntimeException('Top voter configuration service is invalid.');
        }
        $accounts = [];
        foreach ($repository->currentWeek($configuration->limit) as $index => $account) {
            $accounts[] = [
                'rank' => $index + 1,
                'nickname' => $account['nickname'],
                'votes' => $account['votes'],
                'url' => site_url('profile/' . $account['accountId']),
            ];
        }

        return service('smartyRenderer')->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'fragment.tpl',
            [
                'accounts' => $accounts,
                'hasAccounts' => $accounts !== [],
                'giftboxUrl' => $this->giftboxUrl(),
                'text' => $this->text(),
            ],
        );
    }

    private function giftboxUrl(): string
    {
        $assets = service('assetUrlGenerator');
        if (!$assets instanceof AssetUrlGenerator) {
            return '';
        }

        try {
            return $assets->module('sidebox_topvoters', 'images/giftbox.png');
        } catch (RuntimeException) {
            return '';
        }
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = ['title', 'resetWeekly', 'votes', 'empty', 'footer', 'viewProfile'];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('SideboxTopvoters.' . $key),
                $keys,
            ),
        );
    }
}
