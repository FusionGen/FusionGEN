<?php

declare(strict_types=1);

namespace Modules\SideboxShoutbox;

use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxShoutbox\Infrastructure\ShoutboxSettings;

/** Renders a lightweight shell; shout data is loaded after the page response. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        /** @var ShoutboxSettings $settings */
        $settings = module_service('sidebox_shoutbox', 'settings');

        return service('smartyRenderer')->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'messagesUrl' => site_url('sidebox_shoutbox/messages')
                    . '?placement=' . $sidebox->id,
                'submitUrl' => site_url('sidebox_shoutbox/submit')
                    . '?placement=' . $sidebox->id,
                'deleteBaseUrl' => site_url('sidebox_shoutbox/delete'),
                'placementId' => $sidebox->id,
                'loginUrl' => site_url('login'),
                'profileBaseUrl' => site_url('profile'),
                'refreshInterval' => $settings->refreshInterval,
                'messageLimit' => 255,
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
            'loading',
            'unavailable',
            'empty',
            'enter',
            'submit',
            'loginToSubmit',
            'said',
            'viewProfile',
            'ago',
            'newer',
            'older',
            'delete',
            'confirmDeleteTitle',
            'confirmDelete',
            'cancel',
            'messageInvalid',
            'deleteFailed',
            'notAllowed',
            'manifestName',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang(
                    'SideboxShoutbox.' . $key,
                ),
                $keys,
            ),
        );
    }
}
