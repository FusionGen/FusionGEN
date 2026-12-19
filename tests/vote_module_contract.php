<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;

require __DIR__ . '/../vendor/autoload.php';

$root = dirname(__DIR__);
$module = $root . '/modules/vote';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$public = (string) file_get_contents($module . '/Controllers/VoteController.php');
$callback = (string) file_get_contents($module . '/Controllers/CallbackController.php');
$admin = (string) file_get_contents($module . '/Controllers/VoteAdminController.php');
$repository = (string) file_get_contents($module . '/Infrastructure/VoteRepository.php');
$registry = (string) file_get_contents($module . '/Infrastructure/CallbackRegistry.php');
$migration = (string) file_get_contents($root . '/app/Database/Migrations/2026-08-11-000012_HardenVoteModule.php');
$filters = (string) file_get_contents($root . '/app/Config/Filters.php');

require_once $module . '/Controllers/VoteController.php';
$controller = new Modules\Vote\Controllers\VoteController();
$clickLink = new ReflectionMethod($controller, 'clickVoteUrl');
$safeLink = new ReflectionMethod($controller, 'safeUrl');
$template = 'https://votes.example.test/listing/123?voter={user_id}';
if (!$safeLink->invoke($controller, $template)
    || $clickLink->invoke($controller, $template, 42) !== 'https://votes.example.test/listing/123?voter=42'
    || $safeLink->invoke($controller, 'http://votes.example.test/?voter={user_id}')
    || $safeLink->invoke($controller, 'https://{user_id}.example.test/vote')
    || $clickLink->invoke($controller, 'https://votes.example.test/vote', 42) !== 'https://votes.example.test/vote') {
    throw new RuntimeException('Direct vote links must expand player IDs without changing or relaxing the HTTPS destination.');
}

foreach (['view', 'view_admin', 'create', 'edit', 'delete'] as $permission) {
    if (!isset($manifest['permissions'][$permission])) {
        throw new RuntimeException('Vote permission is missing: ' . $permission);
    }
}
if (isset($manifest['configuration'], $manifest['routeProvider'], $manifest['namespace'], $manifest['enabled'])) {
    throw new RuntimeException('Vote manifest contains runtime or configuration state.');
}
foreach ([
    "'vote/site'",
    "['GET', 'POST']",
    "'vote/callback/(:segment)/(:segment)'",
    "'view_admin'",
    "'vote.admin.index'",
    "'vote/admin/new'",
    "'vote.admin.create_form'",
    "'vote.admin.create'",
    "'vote.admin.edit'",
    "'vote.admin.delete'",
    "'permission:vote.' . \$permission",
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Vote route is missing: ' . $expected);
    }
}
foreach (['admin_index.tpl', 'admin_form.tpl', 'createForm()', 'editForm(int $id)'] as $expected) {
    if (!str_contains($admin, $expected)) {
        throw new RuntimeException('Vote administration page separation is missing: ' . $expected);
    }
}
if (is_file($module . '/Views/admin.tpl')) {
    throw new RuntimeException('The combined Vote administration template must not remain.');
}
foreach (['validateData(', 'isAJAX()', 'csrf_hash()', 'FILTER_VALIDATE_URL', 'themePageRenderer'] as $expected) {
    if (!str_contains($public . $admin, $expected)) {
        throw new RuntimeException('Vote controller protection is missing: ' . $expected);
    }
}
foreach (["styles: ['css/vote.css']", "scripts: ['js/vote.js']"] as $asset) {
    if (!str_contains($public, $asset)) {
        throw new RuntimeException('Vote page asset integration is missing: ' . $asset);
    }
}
foreach (['GET_LOCK(', 'FOR UPDATE', 'transBegin()', 'ON DUPLICATE KEY UPDATE', 'vote_log', 'account_data', 'monthly_votes'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Atomic vote crediting is incomplete: ' . $expected);
    }
}
foreach (['SITE_CACHE_TTL = 300', 'latestVoteTimes(', 'MAX(time) AS last_vote', "groupBy('vote_site_id')"] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Vote site access still performs uncached or per-site history queries: ' . $expected);
    }
}
if (str_contains($repository, 'nextAllowedAt(')) {
    throw new RuntimeException('Vote panel must not execute one history query per topsite.');
}
foreach ([
    'sourceAllowed(',
    'dns_get_record(',
    'FILTER_FLAG_NO_PRIV_RANGE',
    'bySlug(',
    'account_parameter',
    'account_source',
    "'callback.topserver.live'",
    "'custom'",
] as $expected) {
    if (!str_contains($registry . $callback . (string) file_get_contents($module . '/Config/Callbacks.php'), $expected)) {
        throw new RuntimeException('Allowlisted callback verification is incomplete: ' . $expected);
    }
}
if (str_contains((string) file_get_contents($module . '/Config/Callbacks.php'), 'topstatus.net')) {
    throw new RuntimeException('The unreachable and unsupported TopStatus callback must not remain configured.');
}
foreach (['canViewAdmin', 'view_admin', 'vote_log_site_account_time', 'vote_log_site_ip_time'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Vote migration is incomplete: ' . $expected);
    }
}
if (!str_contains($filters, "'vote/callback/*'")) {
    throw new RuntimeException('Verified machine callbacks must have a narrow CSRF exception.');
}
foreach (['MX_Controller', 'CI_Model', 'get_instance()', 'eval(', 'innerHTML'] as $forbidden) {
    if (str_contains($public . $callback . $admin . $repository . $registry, $forbidden)) {
        throw new RuntimeException('Native Vote retains an unsafe or CI3 dependency: ' . $forbidden);
    }
}
if (str_contains($callback . $admin . $repository . $registry, 'application/modules')
    || !str_contains($public, "site_url('assets/modules/vote/images/vote_sites/'")) {
    throw new RuntimeException('Legacy vote banners must resolve to published module assets.');
}
if (is_dir($root . '/application/modules/vote')) {
    throw new RuntimeException('Legacy Vote module files remain.');
}
if (count(glob($module . '/Assets/images/vote_sites/*') ?: []) !== 12) {
    throw new RuntimeException('Vote topsite assets were not fully migrated.');
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $source = (string) file_get_contents($module . '/Language/' . $locale . '/Vote.php');
    $language = require $module . '/Language/' . $locale . '/Vote.php';
    if (!str_contains($source, '$lang[') || !str_contains($source, 'return $lang;')) {
        throw new RuntimeException('Vote language format is invalid: ' . $locale);
    }
    foreach (['votePanel', 'alreadyVoted', 'topsites', 'permissionViewAdmin', 'configIpLock'] as $key) {
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException('Vote translation is missing: ' . $locale . '.' . $key);
        }
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-vote-' . bin2hex(random_bytes(8));
try {
    $renderer = new SmartyRenderer($compile);
    $text = require $module . '/Language/en/Vote.php';
    $output = $renderer->render($module . '/Views', 'index.tpl', [
        'text' => $text,
        'hasSites' => true, 'action' => '/vote/site', 'csrfName' => 'csrf', 'csrfHash' => 'token',
        'csrfUrl' => '/captcha/csrf', 'formRequestUrl' => '/assets/fusiongen/js/form-request.js',
        'sites' => [
            ['id' => 1, 'vote_sitename' => '<unsafe>', 'vote_image' => '', 'canVote' => true, 'points_per_vote' => 1, 'remaining' => '', 'hour_interval' => 12],
            ['id' => 2, 'vote_sitename' => 'Unavailable', 'vote_image' => '/assets/modules/vote/images/vote_sites/topg.org.gif', 'canVote' => true, 'unavailable' => true],
        ],
    ]);
    if (!str_contains($output, '&lt;unsafe&gt;')) {
        throw new RuntimeException('Vote Smarty output is not escaped.');
    }
    if (!str_contains($output, 'data-csrf-url="/captcha/csrf"')
        || !str_contains($output, 'data-form-request-url="/assets/fusiongen/js/form-request.js"')
        || !str_contains((string) file_get_contents($root . '/app/Filters/FormCsrfFilter.php'), "VoteController::class => ['site']")) {
        throw new RuntimeException('Vote must use the shared CSRF preflight and pre-controller rejection contract.');
    }
    if (substr_count($output, 'action="/vote/site"') !== 1 || !str_contains($output, $text['unavailable'])
        || !str_contains($output, 'src="/assets/modules/vote/images/vote_sites/topg.org.gif"')) {
        throw new RuntimeException('An invalid provider must display a local banner and no submission form.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo 'Vote module contract passed.' . PHP_EOL;
