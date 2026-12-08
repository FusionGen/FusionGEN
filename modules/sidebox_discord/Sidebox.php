<?php

declare(strict_types=1);

namespace Modules\SideboxDiscord;

use CodeIgniter\HTTP\ContentSecurityPolicy;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxDiscord\Infrastructure\DiscordConfiguration;

/** Renders the official Discord guild widget from validated operator configuration. */
final class Sidebox implements SideboxProvider
{
    private const DISCORD_ORIGIN = 'https://discord.com';

    public function render(SideboxInstance $sidebox): string
    {
        $configuration = DiscordConfiguration::load(
            __DIR__ . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Discord.php',
        );

        if ($configuration->configured()) {
            $this->allowDiscordResource($configuration->style);
        }

        return $this->renderer()->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'configured' => $configuration->configured(),
                'fullWidget' => $configuration->style === 0,
                'hasInvite' => $configuration->hasInvite(),
                'inviteLink' => $configuration->inviteLink,
                'widgetUrl' => $configuration->widgetUrl(),
                'text' => [
                    'notConfigured' => (string) lang('SideboxDiscord.notConfigured'),
                    'widgetTitle' => (string) lang('SideboxDiscord.widgetTitle'),
                    'widgetAlt' => (string) lang('SideboxDiscord.widgetAlt'),
                ],
            ],
        );
    }

    private function allowDiscordResource(int $style): void
    {
        $csp = service('csp');
        if (!$csp instanceof ContentSecurityPolicy) {
            return;
        }

        if ($style === 0) {
            $csp->addFrameSrc(self::DISCORD_ORIGIN);

            return;
        }

        $csp->addImageSrc(self::DISCORD_ORIGIN);
    }

    private function renderer(): SmartyRenderer
    {
        return service('smartyRenderer');
    }
}
