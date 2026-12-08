<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;
use Modules\SideboxShoutbox\Infrastructure\ShoutboxRepository;
use Modules\SideboxShoutbox\Infrastructure\ShoutboxSettings;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_shoutbox';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$provider = (string) file_get_contents($module . '/Sidebox.php');
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$repository = (string) file_get_contents($module . '/Infrastructure/ShoutboxRepository.php');
$controller = (string) file_get_contents($module . '/Controllers/ShoutboxController.php');
$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
$javascript = (string) file_get_contents($module . '/Assets/js/sidebox.js');
$css = (string) file_get_contents($module . '/Assets/css/sidebox.css');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-07-000005_CreateShoutbox.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$release = json_decode(
    (string) file_get_contents($root . '/fusiongen.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);

foreach (['shout', 'removeShout', 'shoutAsStaff'] as $permission) {
    if (!is_bool($manifest['permissions'][$permission]['default'] ?? null)) {
        throw new RuntimeException('Shoutbox permission metadata is incomplete: ' . $permission);
    }
}
if (
    ($manifest['permissions']['shout']['default'] ?? null) !== true
    || ($manifest['permissions']['removeShout']['default'] ?? null) !== false
    || ($manifest['permissions']['shoutAsStaff']['default'] ?? null) !== false
    || isset($manifest['roles'])
) {
    throw new RuntimeException('Shoutbox permission defaults or group-only ACL metadata changed.');
}
if (isset($manifest['configuration'], $manifest['enabled'], $manifest['routeProvider'])) {
    throw new RuntimeException('Shoutbox runtime state or configuration leaked into manifest.json.');
}

foreach ([
    "->get(\n            'sidebox_shoutbox/messages'",
    "->post(\n            'sidebox_shoutbox/submit'",
    "->post(\n            'sidebox_shoutbox/delete/(:num)'",
    'permission:sidebox_shoutbox.view',
    'permission:sidebox_shoutbox.shout',
    'permission:sidebox_shoutbox.removeShout',
] as $expected) {
    if (!str_contains(preg_replace('/\s+/', '', $routes), preg_replace('/\s+/', '', $expected))) {
        throw new RuntimeException('Shoutbox route contract is incomplete: ' . $expected);
    }
}
if (str_contains($routes, "->get('sidebox_shoutbox/delete")) {
    throw new RuntimeException('Shout deletion must never be exposed through GET.');
}

foreach (['messagesUrl', 'submitUrl', 'deleteBaseUrl', 'profileBaseUrl', 'smartyRenderer'] as $expected) {
    if (!str_contains($provider, $expected)) {
        throw new RuntimeException('Shoutbox sidebox shell is incomplete: ' . $expected);
    }
}
if (!str_contains($provider, "'placementId' => \$sidebox->id")) {
    throw new RuntimeException('Shoutbox endpoints must receive their placement ID.');
}
if (str_contains($provider, "table('shouts')") || str_contains($provider, '->page(')) {
    throw new RuntimeException('Shoutbox must not query its database during the initial page response.');
}

foreach ([
    "table('shouts')->insert",
    "table('account_data')",
    "->select('*')",
    "->where('id <', \$beforeId)",
    '->limit($limit + 1)',
    'LIMIT 1 FOR UPDATE',
    'transBegin()',
    'transCommit()',
    'transRollback()',
    'mb_check_encoding',
    'instanceof BaseResult',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Shoutbox persistence is incomplete: ' . $expected);
    }
}
foreach ([
    'validateData(',
    'placementProblem()',
    'canViewPlacement(',
    'required|max_length[',
    'required|in_list[delete]',
    "new Permission('sidebox_shoutbox'",
    "service('throttler')->check",
    "hash(\n            'sha256'",
    "'Cache-Control', 'private, no-store, max-age=0'",
    "'X-Content-Type-Options', 'nosniff'",
    "service('cmsAuditLogger')",
] as $expected) {
    if (!str_contains(preg_replace('/\s+/', '', $controller), preg_replace('/\s+/', '', $expected))) {
        throw new RuntimeException('Shoutbox endpoint hardening is incomplete: ' . $expected);
    }
}
if (!str_contains($javascript, "searchParams.set('placement'")) {
    throw new RuntimeException('Shoutbox AJAX requests must carry their placement ID.');
}
if (str_contains($controller, 'getMessage()')) {
    throw new RuntimeException('Shoutbox endpoints must not expose exception messages.');
}

$settings = require $module . '/Config/Shoutbox.php';
$fields = require $module . '/Config/Configuration.php';
foreach (array_keys($settings) as $field) {
    if (($fields[$field]['file'] ?? null) !== 'Config/Shoutbox.php') {
        throw new RuntimeException('Shoutbox configuration ownership is incomplete: ' . $field);
    }
}
if (!str_contains($services, 'ShoutboxSettings::load')) {
    throw new RuntimeException('Shoutbox operator settings are not validated centrally.');
}

foreach ([
    'data-sidebox-shoutbox',
    'data-shoutbox-form',
    'data-shoutbox-messages',
    'data-shoutbox-newer',
    'data-shoutbox-older',
    'data-confirm-delete-title',
] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Shoutbox Smarty shell is incomplete: ' . $expected);
    }
}
if (str_contains($template, '<script') || str_contains($template, 'style=')) {
    throw new RuntimeException('Shoutbox Smarty must remain CSP-safe.');
}
foreach ([
    'fetch(',
    'AbortController',
    '5000',
    "credentials: 'same-origin'",
    'window.location.origin',
    'textContent',
    'replaceChildren',
    'Intl.RelativeTimeFormat',
    'window.Swal.fire',
    'window.confirm',
    'currentPage',
    'visibilityState',
] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Shoutbox client behavior is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'insertAdjacentHTML', 'document.write', 'eval('] as $unsafe) {
    if (str_contains($javascript, $unsafe)) {
        throw new RuntimeException('Shoutbox JavaScript contains an unsafe DOM sink: ' . $unsafe);
    }
}
foreach (['shout_author', 'shout_date', 'shout_staff', 'shout_characters_remaining'] as $legacyClass) {
    if (!str_contains($javascript . $template . $css, $legacyClass)) {
        throw new RuntimeException('Shoutbox theme compatibility class is missing: ' . $legacyClass);
    }
}

foreach ([
    "tableExists('shouts')",
    "addKey(['author', 'date']",
    "addForeignKey(\n                'author'",
    "'utf8mb4_unicode_ci'",
] as $expected) {
    if (!str_contains(preg_replace('/\s+/', '', $migration), preg_replace('/\s+/', '', $expected))) {
        throw new RuntimeException('Shoutbox migration is incomplete: ' . $expected);
    }
}
foreach ([
    'CREATE TABLE `shouts`',
    '`content` varchar(255)',
    'INDEX `fg_shouts_author_date`',
    'CONSTRAINT `fg_shouts_author`',
] as $expected) {
    if (!str_contains($schema, $expected)) {
        throw new RuntimeException('Fresh-install shoutbox schema is incomplete: ' . $expected);
    }
}
if (strcmp($release['databaseMigration'] ?? '', '2026-09-09-000001') < 0) {
    throw new RuntimeException('The release migration level does not include the shoutbox.');
}

$englishKeys = array_keys(require $module . '/Language/en/SideboxShoutbox.php');
sort($englishKeys);
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $path = $module . '/Language/' . $locale . '/SideboxShoutbox.php';
    $phrases = require $path;
    $keys = array_keys($phrases);
    sort($keys);
    if ($keys !== $englishKeys || !str_contains((string) file_get_contents($path), 'return $lang;')) {
        throw new RuntimeException('Shoutbox language keys differ for locale: ' . $locale);
    }
    foreach ($phrases as $key => $phrase) {
        if (!is_string($phrase) || $phrase === '') {
            throw new RuntimeException('Shoutbox translation is empty: ' . $locale . '.' . $key);
        }
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-shoutbox-' . bin2hex(random_bytes(8));
try {
    $renderer = new SmartyRenderer($compile);
    $output = $renderer->render(
        $module . '/Views',
        'sidebox.tpl',
        [
            'messagesUrl' => '/sidebox_shoutbox/messages?unsafe=<value>',
            'submitUrl' => '/sidebox_shoutbox/submit',
            'deleteBaseUrl' => '/sidebox_shoutbox/delete',
            'loginUrl' => '/login',
            'profileBaseUrl' => '/profile',
            'refreshInterval' => 30,
            'messageLimit' => 255,
            'csrfName' => 'csrf_test_name',
            'csrfHash' => 'csrf-value',
            'text' => array_fill_keys($englishKeys, '<unsafe>'),
        ],
    );
    if (
        !str_contains($output, 'data-messages-url="/sidebox_shoutbox/messages?unsafe=&lt;value&gt;"')
        || str_contains($output, '<unsafe>')
    ) {
        throw new RuntimeException('Shoutbox Smarty output was not escaped safely.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

require_once $module . '/Infrastructure/ShoutboxRepository.php';
$repositoryInstance = (new ReflectionClass(ShoutboxRepository::class))
    ->newInstanceWithoutConstructor();
$content = new ReflectionMethod($repositoryInstance, 'content');
$positiveId = new ReflectionMethod($repositoryInstance, 'positiveId');
if (
    $content->invoke($repositoryInstance, " Hello\0\r\nworld ") !== "Hello\nworld"
    || $content->invoke($repositoryInstance, str_repeat('x', 256)) !== ''
    || $positiveId->invoke($repositoryInstance, '2147483647') !== 2_147_483_647
    || $positiveId->invoke($repositoryInstance, '01') !== 0
) {
    throw new RuntimeException('Shoutbox database values are not normalized safely.');
}

require_once $module . '/Infrastructure/ShoutboxSettings.php';
$validatedSettings = ShoutboxSettings::load($module . '/Config/Shoutbox.php');
if ($validatedSettings->shoutsPerPage !== 5 || $validatedSettings->refreshInterval !== 30) {
    throw new RuntimeException('Shoutbox configuration defaults are invalid.');
}

foreach (['MX_Controller', 'CI_Model', 'get_instance()', '$_GET', '$_POST'] as $legacy) {
    if (str_contains($provider . $repository . $controller, $legacy)) {
        throw new RuntimeException('Shoutbox retains a forbidden legacy API: ' . $legacy);
    }
}
if (is_dir($root . '/application/modules/sidebox_shoutbox')) {
    throw new RuntimeException('The legacy shoutbox sidebox must remain removed.');
}

echo 'Shoutbox sidebox contract passed.' . PHP_EOL;
