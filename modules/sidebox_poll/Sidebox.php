<?php

declare(strict_types=1);

namespace Modules\SideboxPoll;

use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;

/** Renders a lightweight shell; poll data is loaded after the page response. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        return service('smartyRenderer')->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'stateUrl' => site_url('sidebox_poll/state')
                    . '?placement=' . $sidebox->id,
                'voteUrl' => site_url('sidebox_poll/vote')
                    . '?placement=' . $sidebox->id,
                'loginUrl' => site_url('login'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->text(),
            ],
        );
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'moduleName',
            'noPoll',
            'results',
            'options',
            'vote',
            'loginToVote',
            'loading',
            'unavailable',
            'voteFailed',
            'votes',
            'previous',
            'next',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang(
                    'SideboxPoll.' . $key,
                ),
                $keys,
            ),
        );
    }
}
