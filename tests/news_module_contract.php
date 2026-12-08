<?php

declare(strict_types=1);

$manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/news/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
if (array_key_exists('namespace', $manifest) || array_key_exists('routeProvider', $manifest)) {
    throw new RuntimeException('News must use the automatic native CI4 module convention.');
}
if (($manifest['permissions']['post_comment_as_staff']['default'] ?? null) !== false) {
    throw new RuntimeException('News must declare its staff-comment permission with a safe default.');
}
if (isset($manifest['roles'])) {
    throw new RuntimeException('News permissions must be assigned to groups, not manifest roles.');
}

$routes = (string) file_get_contents(__DIR__ . '/../modules/news/Config/Routes.php');
foreach (["get('/',", "get('news',", "get('news/(:num)',"] as $route) {
    if (!str_contains($routes, $route)) {
        throw new RuntimeException('Missing required explicit News route: ' . $route);
    }
}
if (!str_contains($routes, "get('news/rss'")) {
    throw new RuntimeException('News RSS route is missing.');
}

if (!str_contains($routes, "'permission:news.view'")) {
    throw new RuntimeException('Public News routes must use the explicit native view permission.');
}
if (!str_contains($routes, "get('/', 'Modules\\\\News\\\\Controllers\\\\NewsController::index'") || !str_contains($routes, "['as' => 'news.home']")) {
    throw new RuntimeException('The site root must resolve directly to the enabled News module.');
}

$repository = (string) file_get_contents(__DIR__ . '/../modules/news/Infrastructure/NewsArticleRepository.php');
$commentRepository = (string) file_get_contents(__DIR__ . '/../modules/news/Infrastructure/NewsCommentRepository.php');
$cache = (string) file_get_contents(__DIR__ . '/../modules/news/Infrastructure/NewsCache.php');
$services = (string) file_get_contents(__DIR__ . '/../modules/news/Config/Services.php');
$configurationFields = require __DIR__ . '/../modules/news/Config/Configuration.php';
if (
    !str_contains($repository, "->table('articles')")
    || !str_contains($repository, "->table('account_data')")
    || !str_contains($repository, 'public function count(): int')
    || str_contains($repository, 'CI_Model')
) {
    throw new RuntimeException('News must use a native CI4 repository for the articles table.');
}

foreach (['index.tpl', 'show.tpl'] as $view) {
    $content = (string) file_get_contents(__DIR__ . '/../modules/news/Views/' . $view);
    if (!str_contains($content, '{$article.')) {
        throw new RuntimeException('News output must render article values through Smarty in ' . $view . '.');
    }
}

foreach (['index.tpl', 'show.tpl'] as $view) {
    $content = (string) file_get_contents(__DIR__ . '/../themes/default/modules/news/' . $view);
    foreach (['news-article', 'article-head', 'article-body', 'article-content'] as $class) {
        if (!str_contains($content, $class)) {
            throw new RuntimeException('News theme override must preserve class "' . $class . '" in ' . $view . '.');
        }
    }
    if (str_contains($content, '<h1')) {
        throw new RuntimeException('News must use the central theme page title in ' . $view . '.');
    }
}
$layout = (string) file_get_contents(__DIR__ . '/../themes/default/Views/layout.tpl');
if (!str_contains($layout, 'section-pageheader') || !str_contains($layout, 'id="page-title"')) {
    throw new RuntimeException('News requires the central theme page header contract.');
}

$controller = (string) file_get_contents(__DIR__ . '/../modules/news/Controllers/NewsController.php');
if (!str_contains($controller, 'smartyRenderer') || !str_contains($controller, 'index.tpl')) {
    throw new RuntimeException('News must use the constrained CI4 Smarty renderer.');
}
foreach (['validateData(', 'pagination(', 'NewsVideoUrl', 'CmsHtmlSanitizer', 'authorUrl'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('News delivery is missing its completed public contract: ' . $expected);
    }
}
foreach ([
    '$this->cache->collection(',
    '$this->cache->count(',
    '$this->cache->article(',
    'JsonTranslations::value(',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('News structured-data caching is incomplete: ' . $expected);
    }
}
foreach (['invalidateArticle(', 'invalidateCollection()'] as $expected) {
    if (!str_contains($repository, $expected) || !str_contains($commentRepository, $expected)) {
        throw new RuntimeException('News mutation cache invalidation is incomplete: ' . $expected);
    }
}
foreach (['fusionDataCache', 'NewsArticleRepository', 'NewsCommentRepository'] as $expected) {
    if (!str_contains($services, $expected)) {
        throw new RuntimeException('News module cache services are incomplete: ' . $expected);
    }
}
if (str_contains($cache, 'Smarty') || str_contains($cache, 'render(')) {
    throw new RuntimeException('News cache must never contain rendered Smarty HTML.');
}
$configuration = require __DIR__ . '/../modules/news/Config/News.php';
if (
    ($configuration['articles_per_page'] ?? null) !== 5
    || ($configuration['excerpt_characters'] ?? null) !== 650
    || ($configuration['cache_seconds'] ?? null) !== 300
    || ($configuration['rss_limit'] ?? null) !== 20
) {
    throw new RuntimeException('News operator defaults must preserve the established list behavior.');
}
if (
    ($configurationFields['cache_seconds']['min'] ?? null) !== 0
    || ($configurationFields['cache_seconds']['max'] ?? null) !== 3600
) {
    throw new RuntimeException('News cache lifetime is not safely operator-configurable.');
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require __DIR__ . '/../modules/news/Language/' . $locale . '/News.php';
    if (
        !is_string($language['configCacheSeconds'] ?? null)
        || !is_string($language['configRssLimit'] ?? null)
        || !is_string($language['feedDescription'] ?? null)
    ) {
        throw new RuntimeException('News cache setting translation is missing: ' . $locale);
    }
    foreach ([
        'permissionPostCommentAsStaff',
    ] as $languageKey) {
        if (!is_string($language[$languageKey] ?? null)) {
            throw new RuntimeException(
                'News permission translation is missing: ' . $locale . '.' . $languageKey,
            );
        }
    }
}
$templates = implode("\n", [
    (string) file_get_contents(__DIR__ . '/../modules/news/Views/index.tpl'),
    (string) file_get_contents(__DIR__ . '/../modules/news/Views/show.tpl'),
]);
foreach (['news-gallery', 'news-video', 'sanitized_html', 'news-pagination'] as $expected) {
    if (!str_contains($templates, $expected)) {
        throw new RuntimeException('News templates are missing media or pagination support: ' . $expected);
    }
}

require __DIR__ . '/../modules/news/Infrastructure/NewsVideoUrl.php';
$videos = new \Modules\News\Infrastructure\NewsVideoUrl();
if (
    $videos->embed('https://youtu.be/dQw4w9WgXcQ') !== 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'
    || $videos->embed('https://vimeo.com/123456') !== 'https://player.vimeo.com/video/123456'
    || $videos->embed('https://example.com/video') !== null
    || $videos->embed('javascript:alert(1)') !== null
) {
    throw new RuntimeException('News video URLs must be reduced to allowlisted HTTPS embed origins.');
}

echo "News module contract passed.\n";
