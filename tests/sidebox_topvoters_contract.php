<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;
use Modules\SideboxTopvoters\Infrastructure\TopVoterConfiguration;
use Modules\SideboxTopvoters\Infrastructure\TopVoterRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_topvoters';
require_once $module . '/Infrastructure/TopVoterRepository.php';
require_once $module . '/Infrastructure/TopVoterConfiguration.php';

$required = [
    'manifest.json',
    'Sidebox.php',
    'Config/Configuration.php',
    'Config/Services.php',
    'Config/Topvoters.php',
    'Infrastructure/TopVoterRepository.php',
    'Infrastructure/TopVoterConfiguration.php',
    'Controllers/SideboxTopvotersController.php',
    'Views/sidebox.tpl',
    'Views/fragment.tpl',
    'Assets/css/sidebox.css',
    'Assets/js/sidebox.js',
    'Assets/images/giftbox.png',
];
foreach ($required as $file) {
    if (!is_file($module . '/' . $file)) {
        throw new RuntimeException('Top voters module file is missing: ' . $file);
    }
}

$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
if (
    ($manifest['name'] ?? null) !== 'SideboxTopvoters.manifestName'
    || ($manifest['permissions']['view']['default'] ?? null) !== true
    || isset($manifest['roles'])
) {
    throw new RuntimeException('Top voters permission metadata is invalid.');
}
foreach (['enabled', 'config', 'configuration', 'routeProvider'] as $forbidden) {
    if (array_key_exists($forbidden, $manifest)) {
        throw new RuntimeException('Top voters manifest contains runtime configuration.');
    }
}

$metadata = require $module . '/Config/Configuration.php';
if (array_keys($metadata) !== ['limit', 'cache_seconds']) {
    throw new RuntimeException('Top voters configuration metadata is incomplete.');
}
foreach ($metadata as $definition) {
    if (($definition['file'] ?? null) !== 'Config/Topvoters.php') {
        throw new RuntimeException('Top voters settings must remain in Config/Topvoters.php.');
    }
}

$configuration = new TopVoterConfiguration(5, 3_600);
if ($configuration->limit !== 5 || $configuration->cacheSeconds !== 3_600) {
    throw new RuntimeException('Top voters typed configuration is invalid.');
}

$sidebox = (string) file_get_contents($module . '/Sidebox.php');
$repository = (string) file_get_contents($module . '/Infrastructure/TopVoterRepository.php');
$shell = (string) file_get_contents($module . '/Views/sidebox.tpl');
$template = (string) file_get_contents($module . '/Views/fragment.tpl');
$controller = (string) file_get_contents($module . '/Controllers/SideboxTopvotersController.php');
$script = (string) file_get_contents($module . '/Assets/js/sidebox.js');
$css = (string) file_get_contents($module . '/Assets/css/sidebox.css');
foreach ([
    "module_service('sidebox_topvoters', 'repository')",
    "module_service('sidebox_topvoters', 'configuration')",
    "site_url('profile/'",
    "'images/giftbox.png'",
    'smartyRenderer',
] as $expected) {
    if (!str_contains($sidebox, $expected)) {
        throw new RuntimeException('Top voters sidebox is incomplete: ' . $expected);
    }
}
foreach (["site_url('sidebox_topvoters/content')", "'fragment.tpl'"] as $expected) {
    if (!str_contains($sidebox, $expected)) {
        throw new RuntimeException('Top voters module-owned endpoint is incomplete: ' . $expected);
    }
}
foreach (['implements AutoRouteController', 'validateData(', 'canViewPlacement(', 'no-store'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Top voters controller is incomplete: ' . $expected);
    }
}
foreach (['data-sidebox-topvoters', 'data-content-url'] as $expected) {
    if (!str_contains($shell, $expected)) {
        throw new RuntimeException('Top voters shell is incomplete: ' . $expected);
    }
}
foreach (['fetch(', 'DOMParser', 'replaceChildren'] as $expected) {
    if (!str_contains($script, $expected)) {
        throw new RuntimeException('Top voters loader is incomplete: ' . $expected);
    }
}
foreach ([
    "table('vote_log AS vote')",
    "join('account_data AS profile'",
    "select('vote.user_id, profile.nickname, COUNT(*) AS vote_count')",
    "where('vote.time >='",
    "where('vote.time <'",
    "groupBy(['vote.user_id', 'profile.nickname'])",
    "orderBy('vote_count', 'DESC', false)",
    'instanceof BaseResult',
    'cache->save(',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Top voters repository is incomplete: ' . $expected);
    }
}

$reader = (new ReflectionClass(TopVoterRepository::class))->newInstanceWithoutConstructor();
$range = new ReflectionMethod($reader, 'weekRange');
[$start, $end] = $range->invoke($reader, new DateTimeImmutable('2026-09-09 12:00:00+02:00'));
if (
    (new DateTimeImmutable('@' . $start))->setTimezone(new DateTimeZone('+02:00'))->format('Y-m-d H:i:s') !== '2026-09-07 00:00:00'
    || (new DateTimeImmutable('@' . $end))->setTimezone(new DateTimeZone('+02:00'))->format('Y-m-d H:i:s') !== '2026-09-14 00:00:00'
) {
    throw new RuntimeException('Top voters ISO week boundaries are incorrect.');
}
$normalize = new ReflectionMethod($reader, 'normalize');
$accounts = $normalize->invoke($reader, [[
    'user_id' => '7',
    'nickname' => "Voter\x00",
    'vote_count' => '3',
], [
    'user_id' => 'invalid',
    'nickname' => 'Skipped',
    'vote_count' => '2',
]], 5);
if ($accounts !== [['accountId' => 7, 'nickname' => 'Voter', 'votes' => 3]]) {
    throw new RuntimeException('Top voters result normalization is unsafe.');
}

foreach (['sidebox-topvoters__widget', 'sidebox-topvoters__accounts', 'sidebox-topvoters__gift'] as $expected) {
    if (!str_contains($template . $css, $expected)) {
        throw new RuntimeException('Top voters presentation is incomplete: ' . $expected);
    }
}
foreach (['<script', 'style=', 'onclick=', 'href="javascript:', 'nofilter'] as $forbidden) {
    if (stripos($template, $forbidden) !== false) {
        throw new RuntimeException('Top voters template contains unsafe inline behavior: ' . $forbidden);
    }
}

$keys = null;
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/SideboxTopvoters.php';
    if (!is_array($language) || in_array('', $language, true)) {
        throw new RuntimeException('Top voters language is incomplete: ' . $locale);
    }
    if ($keys !== null && array_keys($language) !== $keys) {
        throw new RuntimeException('Top voters language keys differ: ' . $locale);
    }
    $keys = array_keys($language);
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-topvoters-' . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render(
        $module . '/Views',
        'fragment.tpl',
        [
            'accounts' => [[
                'rank' => 1,
                'nickname' => '<Voter>',
                'votes' => 4,
                'url' => '/profile/7',
            ]],
            'hasAccounts' => true,
            'giftboxUrl' => '/assets/giftbox.png',
            'text' => [
                'title' => 'Top voters',
                'resetWeekly' => 'Weekly',
                'votes' => 'votes',
                'empty' => 'Empty',
                'footer' => 'Vote',
                'viewProfile' => 'View profile',
            ],
        ],
        false,
    );
    if (!str_contains($output, '&lt;Voter&gt;') || str_contains($output, '<Voter>')) {
        throw new RuntimeException('Top voters Smarty output is not escaped safely.');
    }
} finally {
    if (is_dir($compile)) {
        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($compile, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($compile);
    }
}

$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-07-000007_AddTopVoterIndex.php',
);
$voteRepository = (string) file_get_contents(
    $root . '/modules/vote/Infrastructure/VoteRepository.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$release = json_decode((string) file_get_contents($root . '/fusiongen.json'), true, 512, JSON_THROW_ON_ERROR);
foreach (['vote_log_time_user', "['time', 'user_id']", 'processIndexes'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Top voters migration is incomplete: ' . $expected);
    }
}
if (
    !str_contains($schema, 'INDEX `vote_log_time_user`(`time`, `user_id`)')
    || strcmp($release['databaseMigration'] ?? '', '2026-09-09-000001') < 0
) {
    throw new RuntimeException('Fresh-install or release migration metadata is stale.');
}
if (!str_contains($voteRepository, '$maximum = 168;')) {
    throw new RuntimeException('Vote history does not retain a complete ranking week.');
}

foreach (['MX_Controller', 'CI_Model', '$this->load->', 'application/modules'] as $legacy) {
    if (str_contains($sidebox . $repository, $legacy)) {
        throw new RuntimeException('Top voters retains legacy code: ' . $legacy);
    }
}

echo 'Top voters sidebox contract passed.' . PHP_EOL;
