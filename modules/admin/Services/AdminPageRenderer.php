<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use FusionGen\Modules\CurrentModuleResolver;
use FusionGen\Rendering\RenderedPage;
use FusionGen\Rendering\SmartyRenderer;
use RuntimeException;

/** Renders every native module administration page in the shared admin shell. */
final class AdminPageRenderer
{
    public function __construct(
        private readonly SmartyRenderer $smarty,
        private readonly CurrentModuleResolver $currentModule,
        private readonly AdminPageAssetCollector $assets,
        private readonly AdminShellContextBuilder $shell,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function render(
        string $templateDirectory,
        string $template,
        array $data = [],
        string $title = 'FusionGEN',
        string $locale = 'en',
        bool $fusionEditor = false,
    ): string {
        $module = $this->currentModule->slug();
        if ($module === null) {
            throw new RuntimeException('Admin pages require a native module controller.');
        }

        $content = $this->smarty->render(
            $templateDirectory,
            $template,
            $data,
            false,
        );
        $assets = $this->assets->collect($module, $fusionEditor);

        return $this->smarty->render(
            $assets->themePath . DIRECTORY_SEPARATOR . 'Views',
            'layout.tpl',
            $this->shell->build(
                $locale,
                $title,
                new RenderedPage($content),
                $assets,
            ),
            false,
        );
    }
}
