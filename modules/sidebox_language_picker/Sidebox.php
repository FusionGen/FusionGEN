<?php

namespace Modules\SideboxLanguagePicker;

use Config\App;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;

/** Conventional provider for a language-picker sidebox placement. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        $current = service('request')->getLocale();
        $languages = [];
        foreach (config(App::class)->supportedLocales as $code) {
            $languages[] = [
                'code' => $code,
                'name' => lang('SideboxLanguagePicker.language.' . $code),
                'current' => $code === $current,
            ];
        }

        return $this->renderer()->render(__DIR__ . DIRECTORY_SEPARATOR . 'Views', 'sidebox.tpl', [
            'action' => site_url('sidebox_language_picker/set-locale'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'returnTo' => $this->returnPath(),
            'languages' => $languages,
        ]);
    }

    private function renderer(): SmartyRenderer
    {
        return service('smartyRenderer');
    }

    private function returnPath(): string
    {
        $path = service('request')->getUri()->getPath();

        return '/' . ltrim($path, '/');
    }
}
