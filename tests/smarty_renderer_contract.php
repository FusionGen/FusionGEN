<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Sideboxes\RenderedSidebox;
use FusionGen\Rendering\RenderedPage;
use FusionGen\Rendering\SanitizedHtml;

defined('WRITEPATH') || define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);

if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return $key;
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Sideboxes/RenderedSidebox.php';
require __DIR__ . '/../app/FusionGen/Rendering/RenderedPage.php';
require __DIR__ . '/../app/FusionGen/Rendering/SanitizedHtml.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-smarty-' . bin2hex(random_bytes(8));
$templates = $root . DIRECTORY_SEPARATOR . 'templates';
$compile = $root . DIRECTORY_SEPARATOR . 'compile';

try {
    mkdir($templates, 0775, true);
    file_put_contents($templates . DIRECTORY_SEPARATOR . 'safe.tpl', '<p>{$value}</p>');
    file_put_contents($templates . DIRECTORY_SEPARATOR . 'unsafe.tpl', '<p>{$value nofilter}</p>');
    file_put_contents($templates . DIRECTORY_SEPARATOR . 'unsafe_partial.tpl', '<p>{$value nofilter}</p>');
    file_put_contents($templates . DIRECTORY_SEPARATOR . 'unsafe_include.tpl', "{include file='unsafe_partial.tpl'}");
    file_put_contents($templates . DIRECTORY_SEPARATOR . 'legacy_lang.tpl', "<p>{lang('poor', 'store')}</p>");
    file_put_contents($templates . DIRECTORY_SEPARATOR . 'sidebox.tpl', '{sidebox_content item=$sidebox}');
    file_put_contents($templates . DIRECTORY_SEPARATOR . 'page.tpl', '{page_content item=$page}');
    file_put_contents($templates . DIRECTORY_SEPARATOR . 'sanitized.tpl', '{sanitized_html item=$html}');

    $renderer = new SmartyRenderer($compile);
    $output = $renderer->render($templates, 'safe.tpl', ['value' => '<script>alert(1)</script>']);
    if ($output !== '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>') {
        throw new RuntimeException('Smarty output must be escaped by default.');
    }
    if ($renderer->render($templates, 'legacy_lang.tpl') !== '<p>Store.poor</p>') {
        throw new RuntimeException('Smarty must support the native legacy-style language call syntax.');
    }
    if ($renderer->render($templates, 'sidebox.tpl', ['sidebox' => new RenderedSidebox(1, 'status', 'Status', '<section>Rendered sidebox</section>')]) !== '<section>Rendered sidebox</section>') {
        throw new RuntimeException('Smarty may output only a trusted native sidebox rendering without escaping it again.');
    }
    if ($renderer->render($templates, 'page.tpl', ['page' => new RenderedPage('<article>Rendered page</article>')]) !== '<article>Rendered page</article>') {
        throw new RuntimeException('Smarty may output only a trusted native page rendering without escaping it again.');
    }
    if ($renderer->render($templates, 'sanitized.tpl', ['html' => new SanitizedHtml('<strong>Safe HTML</strong>')]) !== '<strong>Safe HTML</strong>') {
        throw new RuntimeException('Smarty may output only explicitly sanitized CMS HTML without escaping it again.');
    }

    $layout = $renderer->render(__DIR__ . '/../themes/default/Views', 'layout.tpl', [
        'locale' => 'en',
        'title' => 'Home',
        'siteTitle' => 'FusionGEN',
        'siteDescription' => '',
        'siteKeywords' => '',
        'serverName' => 'FusionGEN',
        'assets' => [],
        'assetStyleUrl' => '',
        'styleUrls' => ['/assets/modules/demo/css/dashboard.css'],
        'scriptUrls' => ['/assets/modules/demo/js/dashboard.js'],
        'homeUrl' => '/',
        'loginUrl' => '/login',
        'registerUrl' => '/register',
        'accountUrl' => '/ucp',
        'avatarUrl' => '/ucp/avatar',
        'voteUrl' => '/vote',
        'donateUrl' => '/donate',
        'storeUrl' => '/store',
        'logoutUrl' => '/logout',
        'localeUrl' => '/sidebox_language_picker',
        'social' => [],
        'csrfName' => 'csrf_test',
        'csrfHash' => 'hash',
        'text' => [
            'backgroundRequestFailed' => 'Background request unavailable.',
            'home' => 'Home',
            'login' => 'Login',
            'register' => 'Register',
            'language' => 'Language',
            'sideboxes' => 'Sideboxes',
            'welcome' => 'Welcome',
            'account' => 'Account',
            'vote' => 'Vote',
            'donate' => 'Donate',
            'store' => 'Store',
            'logout' => 'Logout',
            'donationPoints' => 'donation points',
            'votingPoints' => 'voting points',
            'footerLegal' => 'Legal',
            'copyright' => 'All rights reserved',
            'breadcrumb' => 'Breadcrumb',
            'voteReminderTitle' => 'Support the server',
            'voteReminderMessage' => 'Please vote.',
            'voteNow' => 'Vote now',
            'dismiss' => 'Not now',
        ],
        'page' => new RenderedPage('<article>Home content</article>'),
        'moduleSlug' => 'news',
        'hasSideboxes' => true,
        'hasSlider' => false,
        'analytics' => ['configured' => false],
        'slides' => [],
        'menuTop' => [],
        'menuSide' => [],
        'menuBottom' => [],
        'account' => ['online' => false, 'nickname' => '', 'dp' => 0, 'vp' => 0, 'avatarUrl' => ''],
        'sideboxes' => [new RenderedSidebox(1, 'status', 'Realm status', '<p>Online</p>')],
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => '/', 'current' => false],
            ['label' => 'News', 'url' => '', 'current' => true],
        ],
        'voteReminder' => ['show' => true, 'imageUrl' => '/uploads/vote.png'],
    ]);
    if (!str_contains($layout, 'sidebox-status') || !str_contains($layout, 'Realm status</h3>') || !str_contains($layout, '<p>Online</p>')) {
        throw new RuntimeException('Default Smarty layout must read native rendered sideboxes as objects.');
    }
    if (
        !str_contains($layout, 'aria-current="page"')
        || !str_contains($layout, 'id="vote_reminder"')
        || !str_contains($layout, 'src="/uploads/vote.png"')
    ) {
        throw new RuntimeException('Default Smarty layout must render breadcrumbs and the vote reminder safely.');
    }
    if (
        !str_contains($layout, '<link rel="stylesheet" href="/assets/modules/demo/css/dashboard.css">')
        || !str_contains($layout, '<script src="/assets/modules/demo/js/dashboard.js" defer></script>')
        || strpos($layout, '/assets/modules/demo/js/dashboard.js') > strpos($layout, '</head>')
    ) {
        throw new RuntimeException('Module page CSS and deferred JavaScript must be emitted in the document head.');
    }

    $article = [
        'id' => 1,
        'commentCount' => 2,
        'commentsLabel' => 'Comments (2)',
        'commentsEnabled' => true,
        'author' => 'Writer',
        'authorUrl' => '/profile/1',
        'publishedAt' => '2026-08-17 12:00',
        'publishedAtIso' => '2026-08-17T12:00:00+00:00',
        'headline' => 'News headline',
        'content' => 'News content',
        'images' => [],
        'hasImages' => false,
        'videoUrl' => '',
        'hasVideo' => false,
        'url' => '/news/1',
    ];
    $newsData = [
        'articles' => [$article],
        'hasArticles' => true,
        'pagination' => [],
        'hasPagination' => false,
        'previousUrl' => '',
        'nextUrl' => '',
        'text' => ['postedBy' => 'Posted by', 'on' => 'on', 'viewProfile' => 'View profile', 'previous' => 'Previous', 'next' => 'Next'],
    ];
    $article['content'] = new SanitizedHtml('<p>News content</p>');
    $newsArticleData = [
        'article' => $article,
        'indexUrl' => '/news',
        'commentsUrl' => '/news/comments/get/1',
        'text' => ['postedBy' => 'Posted by', 'on' => 'on', 'viewProfile' => 'View profile', 'previous' => 'Previous', 'next' => 'Next'],
    ];
    $standardNews = $renderer->render(__DIR__ . '/../modules/news/Views', 'index.tpl', $newsData);
    if (!str_contains($standardNews, 'module-news')) {
        throw new RuntimeException('News standard template must remain theme-independent.');
    }
    $newsIndex = $renderer->render(__DIR__ . '/../themes/default/modules/news', 'index.tpl', $newsData);
    $newsArticle = $renderer->render(
        __DIR__ . '/../themes/default/modules/news',
        'show.tpl',
        $newsArticleData,
    );
    if (!str_contains($newsIndex, 'news-article first-item last-item')) {
        throw new RuntimeException('News index must compile with the original theme article classes.');
    }
    if (!str_contains($newsArticle, 'news-article first-item last-item is-single')) {
        throw new RuntimeException('Single News view must compile with the original theme article classes.');
    }
    $newsComments = $renderer->render(
        __DIR__ . '/../themes/default/modules/news',
        'comments.tpl',
        [
            'comments' => [[
                'id' => 1,
                'author' => 'Player',
                'createdAt' => '2026-08-17 12:00',
                'createdAtIso' => '2026-08-17T12:00:00+00:00',
                'content' => 'Comment',
                'isStaff' => false,
                'deleteUrl' => '/news/comments/delete/1',
            ]],
            'hasComments' => true,
            'canAdd' => true,
            'canRemove' => false,
            'loginUrl' => '/login',
            'postUrl' => '/news/comments/add/1',
            'content' => '',
            'errors' => [],
            'hasErrors' => false,
            'csrfName' => 'csrf_test',
            'csrfHash' => 'hash',
        ],
    );
    if (!str_contains($newsComments, 'news-comments') || !str_contains($newsComments, 'comment_author')) {
        throw new RuntimeException('News comments must compile with their default-theme override.');
    }

    $donate = $renderer->render(
        __DIR__ . '/../themes/default/modules/donate',
        'donate.tpl',
        [
            'text' => [
                'title' => 'Donate',
                'intro' => 'Support the server',
                'success' => 'Success',
                'cancelled' => 'Cancelled',
                'points' => 'Points',
                'pay' => 'Pay',
                'processing' => 'Processing',
                'checkoutFailed' => 'Failed',
                'noMethods' => 'No methods',
            ],
            'status' => '',
            'errorMessage' => '',
            'methods' => [[
                'slug' => 'paypal',
                'name' => 'PayPal',
                'currencySign' => '€',
                'currency' => 'EUR',
                'selected' => true,
                'payText' => 'Pay with PayPal',
                'processingText' => 'Processing',
                'packages' => [['id' => 1, 'points' => 5, 'price' => '1.00']],
            ]],
            'hasMethods' => true,
            'checkoutUrl' => '/donate/checkout',
            'csrfName' => 'csrf_test',
            'csrfHash' => 'hash',
        ],
    );
    if (!str_contains($donate, 'js-donate-checkout') || !str_contains($donate, 'nice_button')) {
        throw new RuntimeException('Donate must compile with its default-theme override.');
    }

    $page = $renderer->render(
        __DIR__ . '/../themes/default/modules/page',
        'show.tpl',
        [
            'page' => [
                'identifier' => 'connect',
                'title' => 'Connect',
                'content' => new SanitizedHtml('<p>Connect safely</p>'),
            ],
        ],
    );
    if (!str_contains($page, 'page-connect') || !str_contains($page, '<p>Connect safely</p>')) {
        throw new RuntimeException('Page must compile with its sanitized default-theme override.');
    }

    $register = $renderer->render(
        __DIR__ . '/../themes/default/modules/register',
        'register.tpl',
        [
            'errors' => [],
            'hasErrors' => false,
            'username' => '',
            'email' => '',
            'formUrl' => '/register',
            'usernameCheckUrl' => '/register/check/username',
            'emailCheckUrl' => '/register/check/email',
            'useCaptcha' => true,
            'captcha' => ['required' => true, 'provider' => 'image', 'siteKey' => '', 'action' => 'register'],
            'captchaUrl' => '/register/captcha',
            'csrfName' => 'csrf_test',
            'csrfHash' => 'hash',
            'text' => [
                'title' => 'Create account',
                'username' => 'Username',
                'email' => 'Email',
                'password' => 'Password',
                'confirmPassword' => 'Confirm password',
                'captcha' => 'Security code',
                'refreshCaptcha' => 'Refresh',
                'submit' => 'Create account',
                'usernameAvailable' => 'Available',
                'usernameUnavailable' => 'Unavailable',
                'emailAvailable' => 'Available',
                'emailUnavailable' => 'Unavailable',
                'checkingAvailability' => 'Checking',
                'unavailable' => 'Unavailable',
            ],
        ],
    );
    if (!str_contains($register, 'page-subbody') || !str_contains($register, 'input-group')) {
        throw new RuntimeException('Register must compile with its original default-theme structure.');
    }

    $login = $renderer->render(
        __DIR__ . '/../themes/default/modules/auth',
        'login.tpl',
        [
            'errors' => ['login' => '<script>alert(1)</script>'],
            'hasErrors' => true,
            'message' => '',
            'username' => '<admin>',
            'loginUrl' => '/login',
            'recoveryUrl' => '/password-recovery',
            'hasRecovery' => true,
            'requiresCaptcha' => true,
            'captcha' => ['required' => true, 'provider' => 'image', 'siteKey' => '', 'action' => 'login'],
            'captchaUrl' => '/login/captcha',
            'csrfName' => 'csrf_test',
            'csrfHash' => '<hash>',
            'text' => [
                'username' => 'Username',
                'password' => 'Password',
                'submit' => 'Sign in',
                'captcha' => 'Security code',
                'refreshCaptcha' => 'Refresh',
                'forgotPassword' => 'Forgot password?',
                'unavailable' => 'Unavailable',
            ],
        ],
    );
    if (
        !str_contains($login, 'auth-login-form')
        || !str_contains($login, '&lt;script&gt;alert(1)&lt;/script&gt;')
        || str_contains($login, '<script>alert(1)</script>')
    ) {
        throw new RuntimeException('Login theme override must compile with escaped user-controlled values.');
    }

    $rendererSource = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php');
    foreach ([
        "registerPlugin(Smarty::PLUGIN_FUNCTION, 't'",
        "registerPlugin(Smarty::PLUGIN_FUNCTION, 'lang'",
        "'sidebox_content'",
        "'page_content'",
        "'sanitized_html'",
        "registerFilter('pre'",
        'LanguagePhrase::key(',
        'lang($key)',
    ] as $expected) {
        if (!str_contains($rendererSource, $expected)) {
            throw new RuntimeException('Smarty must expose only the constrained translation helper: ' . $expected);
        }
    }

    try {
        $renderer->render($templates, 'unsafe.tpl', ['value' => 'ignored']);
        throw new RuntimeException('Smarty nofilter templates must be rejected.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== 'Smarty nofilter output is not permitted.') {
            throw $exception;
        }
    }
    try {
        $renderer->render($templates, 'unsafe_include.tpl', ['value' => 'ignored']);
        throw new RuntimeException('Smarty nofilter include was accepted.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== 'Smarty nofilter output is not permitted.') {
            throw $exception;
        }
    }

    foreach ([false, true] as $immutable) {
        $permissions = $renderer->render(__DIR__ . '/../modules/admin/Views', 'acl_group_form.tpl', [
            'isEditing' => true, 'isImmutable' => $immutable, 'hasErrors' => false,
            'text' => array_fill_keys(['edit', 'create', 'groups', 'back', 'immutableGroup', 'name', 'color', 'description', 'save', 'members', 'accountId', 'addMember', 'actions', 'delete', 'noEntries', 'permissions'], 'Label'),
            'backUrl' => '/admin/acl', 'groupAction' => '/group', 'memberAction' => '/members',
            'permissionsAction' => '/permissions', 'csrfName' => 'csrf', 'csrfHash' => 'test',
            'group' => ['id' => $immutable ? 1 : 8, 'name' => $immutable ? 'Example' : 'Owner'], 'members' => [],
            'permissionGroups' => ['admin' => [
                ['id' => 11, 'name' => 'manage_accounts', 'description' => 'Search and edit account profile data.'],
                ['id' => 12, 'name' => 'empty_description', 'description' => ''],
            ]],
            'assignments' => [11 => true],
        ]);
        if (!str_contains($permissions, 'manage_accounts</strong> <small')
            || !str_contains($permissions, 'class="admin-permission__description">Search and edit account profile data.</small>')
            || !str_contains($permissions, 'value="11" checked' . ($immutable ? ' disabled' : '') . '>')
            || !str_contains($permissions, 'value="12"' . ($immutable ? ' disabled' : '') . '>')) {
            throw new RuntimeException('Permission labels must be separated without changing assignment or disabled state.');
        }
    }

    echo "Smarty renderer contract passed.\n";
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    unlink($templates . DIRECTORY_SEPARATOR . 'safe.tpl');
    unlink($templates . DIRECTORY_SEPARATOR . 'unsafe.tpl');
    unlink($templates . DIRECTORY_SEPARATOR . 'unsafe_partial.tpl');
    unlink($templates . DIRECTORY_SEPARATOR . 'unsafe_include.tpl');
    unlink($templates . DIRECTORY_SEPARATOR . 'legacy_lang.tpl');
    unlink($templates . DIRECTORY_SEPARATOR . 'sidebox.tpl');
    unlink($templates . DIRECTORY_SEPARATOR . 'page.tpl');
    unlink($templates . DIRECTORY_SEPARATOR . 'sanitized.tpl');
    if (is_dir($compile)) {
        rmdir($compile);
    }
    rmdir($templates);
    rmdir($root);
}
