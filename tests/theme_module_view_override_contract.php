<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemeModuleViewResolver;

if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return $key;
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/RenderedPage.php';
require __DIR__ . '/../app/FusionGen/Sideboxes/RenderedSidebox.php';
require __DIR__ . '/../app/FusionGen/Themes/ThemeModuleViewResolver.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

function removeThemeOverrideFixture(string $path): void
{
    if (!is_dir($path)) {
        return;
    }

    foreach (array_diff(scandir($path) ?: [], ['.', '..']) as $entry) {
        $entryPath = $path . DIRECTORY_SEPARATOR . $entry;
        if (is_dir($entryPath) && !is_link($entryPath)) {
            removeThemeOverrideFixture($entryPath);
        } else {
            unlink($entryPath);
        }
    }

    rmdir($path);
}

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-theme-override-' . bin2hex(random_bytes(8));
$modules = $root . DIRECTORY_SEPARATOR . 'modules';
$moduleViews = $modules . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'Views';
$theme = $root . DIRECTORY_SEPARATOR . 'themes' . DIRECTORY_SEPARATOR . 'default';
$overrides = $theme . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'news';
$appViews = $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views';
$compile = $root . DIRECTORY_SEPARATOR . 'compile';

try {
    mkdir($moduleViews, 0775, true);
    mkdir($overrides, 0775, true);
    mkdir($appViews, 0775, true);
    file_put_contents($moduleViews . DIRECTORY_SEPARATOR . 'index.tpl', 'standard {include file=\'partial.tpl\'}');
    file_put_contents($moduleViews . DIRECTORY_SEPARATOR . 'partial.tpl', 'module partial');
    file_put_contents($moduleViews . DIRECTORY_SEPARATOR . 'standard_only.tpl', 'standard only');
    file_put_contents($moduleViews . DIRECTORY_SEPARATOR . 'admin.tpl', 'standard administration');
    file_put_contents($overrides . DIRECTORY_SEPARATOR . 'index.tpl', 'theme override {include file=\'partial.tpl\'}');
    file_put_contents($overrides . DIRECTORY_SEPARATOR . 'admin.tpl', 'unsafe theme administration override');
    file_put_contents($appViews . DIRECTORY_SEPARATOR . 'index.tpl', 'application view');

    $lookups = 0;
    $resolver = new ThemeModuleViewResolver($modules, static function () use ($theme, &$lookups): array {
        $lookups++;

        return ['slug' => 'default', 'path' => $theme];
    });
    $renderer = new SmartyRenderer($compile, $resolver);
    mkdir($theme . DIRECTORY_SEPARATOR . 'Config');
    file_put_contents($theme . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Theme.php', '<?php return ["fixture_label" => "theme-local"];');
    file_put_contents($overrides . DIRECTORY_SEPARATOR . 'config.tpl', '{$themeConfig.fixture_label}');
    if ($renderer->render($moduleViews, 'config.tpl') !== 'theme-local') {
        throw new RuntimeException('Theme module overrides must receive their own configuration.');
    }
    $output = $renderer->render($moduleViews, 'index.tpl');
    if ($output !== 'theme override module partial') {
        throw new RuntimeException('Enabled theme module override did not replace the native template with fallback includes.');
    }
    if ($renderer->render($moduleViews, 'standard_only.tpl') !== 'standard only' || $lookups !== 1) {
        throw new RuntimeException('Theme resolution must fall back to the standard module and cache the active theme.');
    }
    if ($renderer->render($moduleViews, 'admin.tpl') !== 'standard administration') {
        throw new RuntimeException('Public themes must not override module administration templates.');
    }
    if ($renderer->render($appViews, 'index.tpl') !== 'application view') {
        throw new RuntimeException('Theme module overrides must not affect non-module application views.');
    }

    $installerSafeRenderer = new SmartyRenderer(
        $compile . '-installer',
        new ThemeModuleViewResolver($modules, static function (): never {
            throw new RuntimeException('Non-module rendering must not resolve an enabled theme.');
        }),
    );
    if ($installerSafeRenderer->render($appViews, 'index.tpl') !== 'application view') {
        throw new RuntimeException('Installer-safe application rendering failed.');
    }

    $disabledRenderer = new SmartyRenderer(
        $compile . '-disabled',
        new ThemeModuleViewResolver($modules, static fn (): ?array => null),
    );
    if ($disabledRenderer->render($moduleViews, 'index.tpl') !== 'standard module partial') {
        throw new RuntimeException('A disabled theme must not override native module templates.');
    }

    echo "Theme module view override contract passed.\n";
} finally {
    removeThemeOverrideFixture($root);
}
