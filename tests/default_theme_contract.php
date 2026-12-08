<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$manifest = json_decode((string) file_get_contents($root . '/themes/default/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$themeConfiguration = require $root . '/themes/default/Config/Theme.php';
$layout = (string) file_get_contents($root . '/themes/default/Views/layout.tpl');
$themeTemplates = implode("\n", array_map(
    static fn (string $file): string => (string) file_get_contents($file),
    glob($root . '/themes/default/Views/parts/*.tpl') ?: [],
));
$renderer = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemePageRenderer.php');
$errorRenderer = (string) file_get_contents($root . '/app/FusionGen/Rendering/ErrorPageRenderer.php');
$moduleViewResolver = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemeModuleViewResolver.php');
$publicControllers = [
    (string) file_get_contents($root . '/modules/pvp_statistics/Controllers/PvpStatisticsController.php'),
    (string) file_get_contents($root . '/modules/news/Controllers/NewsController.php'),
    (string) file_get_contents($root . '/modules/page/Controllers/PageController.php'),
    (string) file_get_contents($root . '/modules/changelog/Controllers/ChangelogController.php'),
    (string) file_get_contents($root . '/modules/auth/Controllers/AuthController.php'),
    (string) file_get_contents($root . '/modules/sidebox_language_picker/Controllers/SideboxLanguagePickerController.php'),
    (string) file_get_contents($root . '/modules/errors/Controllers/ErrorController.php'),
];
$finalizer = (string) file_get_contents($root . '/app/FusionGen/Installation/InstallationFinalizer.php');

if (($manifest['name'] ?? null) !== 'Theme.manifestName' || ($manifest['area'] ?? null) !== 'frontend' || !is_dir($root . '/themes/default/Assets')) {
    throw new RuntimeException('Default theme must be a native package with publishable assets.');
}
if (($themeConfiguration['sidebox_modules'] ?? null) !== ['news']) {
    throw new RuntimeException('Default theme sidebox page selection must remain theme-owned.');
}
foreach (['{page_content item=$page}', '{sidebox_content item=$sidebox}', 'assetStyleUrl', 'styleUrls', 'scriptUrls', 'siteTitle'] as $expected) {
    if (!str_contains($layout . $themeTemplates, $expected)) {
        throw new RuntimeException('Default theme layout is missing its native contract: ' . $expected);
    }
}
foreach (['{$sidebox->type}', '{$sidebox->title}'] as $expected) {
    if (!str_contains($themeTemplates, $expected)) {
        throw new RuntimeException('Default theme must access native rendered sideboxes as objects: ' . $expected);
    }
}
foreach (['section-topbar', 'header', 'section-slider', 'section-content', 'section-pageheader', 'pagebody page page-{$moduleSlug}', 'footer', 'navbar-side'] as $expected) {
    if (!str_contains($layout . $themeTemplates, $expected)) {
        throw new RuntimeException('Original FusionGEN theme structure is missing: ' . $expected);
    }
}
foreach (['parts/breadcrumbs.tpl', 'parts/vote_reminder.tpl', '$voteReminder.show'] as $expected) {
    if (!str_contains($layout, $expected)) {
        throw new RuntimeException('Default theme navigation/reminder markup is incomplete: ' . $expected);
    }
}
foreach (['modules', 'templateDirectories', 'activeTheme'] as $expected) {
    if (!str_contains($moduleViewResolver, $expected)) {
        throw new RuntimeException('Legacy-compatible theme module view resolution is incomplete: ' . $expected);
    }
}
foreach (['index.tpl', 'show.tpl'] as $template) {
    if (!is_file($root . '/themes/default/modules/news/' . $template)) {
        throw new RuntimeException('Default theme News override is missing: ' . $template);
    }
}
foreach (['page/show.tpl', 'register/register.tpl', 'register/message.tpl', 'auth/login.tpl'] as $template) {
    if (!is_file($root . '/themes/default/modules/' . $template)) {
        throw new RuntimeException('Default theme module override is missing: ' . $template);
    }
}
$publicModuleStyles = [
    'armory.css',
    'auth.css',
    'changelog.css',
    'character.css',
    'donate.css',
    'guild.css',
    'item.css',
    'news.css',
    'online.css',
    'page.css',
    'profile.css',
    'pvp_statistics.css',
    'register.css',
    'sidebox_language_picker.css',
    'store.css',
    'ucp.css',
    'vote.css',
];
foreach ($publicModuleStyles as $style) {
    if (!is_file($root . '/themes/default/Assets/css/modules/' . $style)) {
        throw new RuntimeException('Default theme module style is missing: ' . $style);
    }
}
if (!str_contains($layout, 'id="page-title"') || !str_contains($layout, 'aria-labelledby="page-title"')) {
    throw new RuntimeException('Every public module must use the central accessible page title.');
}
$publicViews = [
    'armory/Views/index.tpl',
    'auth/Views/login.tpl',
    'auth/Views/password_recovery.tpl',
    'auth/Views/password_reset.tpl',
    'auth/Views/totp.tpl',
    'changelog/Views/index.tpl',
    'character/Views/show.tpl',
    'donate/Views/donate.tpl',
    'guild/Views/show.tpl',
    'news/Views/comments.tpl',
    'news/Views/index.tpl',
    'news/Views/show.tpl',
    'page/Views/show.tpl',
    'profile/Views/show.tpl',
    'register/Views/message.tpl',
    'register/Views/register.tpl',
    'sidebox_language_picker/Views/form.tpl',
    'store/Views/store.tpl',
    'ucp/Views/avatar.tpl',
    'ucp/Views/expansion.tpl',
    'ucp/Views/overview.tpl',
    'ucp/Views/security.tpl',
    'ucp/Views/settings.tpl',
    'vote/Views/index.tpl',
];
foreach ($publicViews as $view) {
    if (str_contains((string) file_get_contents($root . '/modules/' . $view), '<h1')) {
        throw new RuntimeException('Public module view duplicates the central page title: ' . $view);
    }
}
foreach (glob($root . '/themes/default/modules/*/*.tpl') ?: [] as $view) {
    if (str_contains((string) file_get_contents($view), '<h1')) {
        throw new RuntimeException('Theme module override duplicates the central page title: ' . $view);
    }
}
foreach (['RenderedPage', 'SideboxRenderer', 'ThemeModuleViewResolver', 'CurrentModuleResolver', 'ModulePageAssetResolver', 'AssetUrlGenerator', 'ThemeNavigationRepository', 'ThemeSliderRepository', 'ThemeAccountSummaryReader', 'ensureThemeAssets', 'styleUrls', 'scriptUrls', 'currentModule', 'themeModuleStyle', 'themeShowsSideboxes', "'sidebox_modules'"] as $expected) {
    if (!str_contains($renderer, $expected)) {
        throw new RuntimeException('Theme page renderer is incomplete: ' . $expected);
    }
}
$manager = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemeManager.php');
if (!str_contains($manager, 'function syncEnabled(')) {
    throw new RuntimeException('An updated enabled theme must be able to republish its package assets safely.');
}

$services = (string) file_get_contents(__DIR__ . '/../app/Config/Services.php');
foreach (['ThemeArea::Frontend', "hash_equals((string) (\$record['manifest_hash'] ?? ''), \$theme['manifest_hash'])", 'syncEnabled($slug)'] as $expected) {
    if (!str_contains($services . $manager, $expected)) {
        throw new RuntimeException('An enabled theme update must republish changed assets on its first request.');
    }
}
$moduleManager = (string) file_get_contents($root . '/app/FusionGen/Modules/ModuleManager.php');
if (!str_contains($moduleManager, 'function syncEnabled(')) {
    throw new RuntimeException('An updated enabled module must be able to republish its package assets safely.');
}
foreach (['vendor/Bootstrap/css/bootstrap.min.css', 'vendor/jQuery/jquery.min.js', 'css/style.css'] as $asset) {
    if (!is_file($root . '/themes/default/Assets/' . $asset)) {
        throw new RuntimeException('Original theme dependency was not moved into the native theme package: ' . $asset);
    }
}
foreach ([
    'vendor/font-awesome/css/font-awesome.min.css',
    'vendor/font-awesome/fonts/fontawesome-webfont.woff2',
] as $asset) {
    if (!is_file($root . '/themes/default/Assets/' . $asset)) {
        throw new RuntimeException('Default theme navigation icon asset is missing: ' . $asset);
    }
}
if (!str_contains($themeTemplates, '$menu.iconClass')) {
    throw new RuntimeException('Default theme navigation does not render allowlisted icons.');
}
foreach (['sidebox_language_picker', 'sidebox_poll', 'sidebox_online_players_extended', 'sidebox_visitors'] as $module) {
    $template = (string) file_get_contents($root . '/modules/' . $module . '/Views/sidebox.tpl');
    $sideboxJavascript = (string) file_get_contents(
        $root . '/modules/' . $module . '/Assets/js/sidebox.js',
    );
    if (str_contains($template, '<script')) {
        throw new RuntimeException('Public sidebox templates must not contain inline JavaScript: ' . $module);
    }
    if (str_contains($sideboxJavascript, 'innerHTML')) {
        throw new RuntimeException('Module sidebox JavaScript must avoid unsafe HTML assignment sinks: ' . $module);
    }
}
foreach (['sideboxStyleUrls', 'sideboxScriptUrls', 'optionalStyle', 'optionalScript'] as $expected) {
    if (!str_contains($renderer, $expected)) {
        throw new RuntimeException('Module-owned sidebox asset discovery is incomplete: ' . $expected);
    }
}
foreach ($publicControllers as $controller) {
    $usesThemeRenderer = str_contains($controller, 'themePageRenderer')
        && str_contains($controller, 'theme->render(');
    $usesSharedErrorRenderer = str_contains($controller, 'ErrorPageRenderer')
        && str_contains($controller, 'pages->render(');
    if (!$usesThemeRenderer && !$usesSharedErrorRenderer) {
        throw new RuntimeException('Each migrated public page must exercise the default theme layout.');
    }
}
if (!str_contains($errorRenderer, 'theme->render(')) {
    throw new RuntimeException('The shared error renderer must exercise the active theme layout.');
}
foreach (['themes->reconcile()', "themes->enable('default')", "themes->enable('admin')"] as $expected) {
    if (!str_contains($finalizer, $expected)) {
        throw new RuntimeException('The installer must activate the default native theme.');
    }
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $root . '/themes/default/Language/' . $locale . '/Theme.php';
    if (!is_array($language)) {
        throw new RuntimeException('Default theme requires $lang-style language phrases for ' . $locale . '.');
    }
    foreach (['register', 'welcome', 'account', 'logout', 'footerLegal', 'copyright', 'breadcrumb', 'voteReminderTitle', 'voteReminderMessage', 'voteNow', 'dismiss'] as $key) {
        if (!isset($language[$key])) {
            throw new RuntimeException('Default theme phrase is missing: ' . $locale . '.' . $key);
        }
    }
}

$headerCss = (string) file_get_contents($root . '/themes/default/Assets/css/parts/header.css');
$headerTemplate = (string) file_get_contents($root . '/themes/default/Views/parts/header.tpl');
if (!preg_match('/\\.header\\s+\\.navbar\\s+\\.navbar-collapse\\s*\\{([^}]+)\\}/s', $headerCss, $collapseRule)
    || preg_match('/display\\s*:\\s*none\\s*(?:!important\\s*)?;/i', $collapseRule[1])
    || !str_contains($headerTemplate, 'data-bs-target="#theme-navigation"')
    || !str_contains($headerTemplate, 'id="theme-navigation" class="navbar-collapse collapse"')
) {
    throw new RuntimeException('Default mobile navigation must use Bootstrap collapse state without permanently hiding the open menu.');
}

echo "Default theme contract passed.\n";
