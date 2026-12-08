<?php

declare(strict_types=1);

namespace Modules\SideboxCustom;

use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxCustom\Infrastructure\CustomContentReader;

/** Conventional provider for operator-authored, sanitized custom sidebox content. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        return service('smartyRenderer')->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'contentUrl' => site_url('sidebox_custom/content') . '?id=' . $sidebox->id,
                'loading' => (string) lang('SideboxCustom.loading'),
                'unavailable' => (string) lang('SideboxCustom.unavailable'),
            ],
        );
    }

    public function content(int $sideboxId, string $locale): string
    {
        return service('cmsHtmlSanitizer')
            ->sanitize($this->reader()->content($sideboxId, $locale))
            ->content;
    }

    private function reader(): CustomContentReader
    {
        return new CustomContentReader(db_connect(), service('fusionDataCache'));
    }
}
