<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Rendering\SmartyRenderer;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$module = $root . '/modules/unstuck';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$controller = (string) file_get_contents($module . '/Controllers/UnstuckController.php');
$unstuck = (string) file_get_contents($module . '/Services/UnstuckService.php');
$javascript = (string) file_get_contents($module . '/Assets/js/unstuck.js');
$styles = (string) file_get_contents($module . '/Assets/css/unstuck.css');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-07-000002_AddUnstuckNavigation.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$release = json_decode(
    (string) file_get_contents($root . '/fusiongen.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
$settings = require $module . '/Config/Unstuck.php';
$fields = require $module . '/Config/Configuration.php';

if (isset($manifest['configuration'])) {
    throw new RuntimeException('Unstuck configuration must not be stored in the manifest.');
}
foreach (['view', 'use'] as $permission) {
    if (
        ($manifest['permissions'][$permission]['default'] ?? null) !== true
    ) {
        throw new RuntimeException('Unstuck ACL metadata is incomplete: ' . $permission);
    }
}
foreach ([
    'price_vote_points',
    'request_ttl_seconds',
    'attempt_revive',
    'revive_command',
    'home_orientation',
] as $field) {
    if (($fields[$field]['file'] ?? null) !== 'Config/Unstuck.php' || !array_key_exists($field, $settings)) {
        throw new RuntimeException('Operator-editable unstuck configuration is incomplete: ' . $field);
    }
}
foreach ([
    "'unstuck'",
    "'unstuck/submit'",
    'permission:unstuck.view',
    'permission:unstuck.use',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Unstuck route contract is incomplete: ' . $expected);
    }
}
if (str_contains($routes, "get('unstuck/submit") || str_contains($controller, '$_POST')) {
    throw new RuntimeException('Unstuck mutations must use a CI4 POST route and request API.');
}
foreach ([
    'validateData(',
    "module_service('ucp', 'characters')",
    "module_service('ucp', 'pages')",
    'renderModule(',
    "setHeader('Cache-Control', 'no-store, private')",
    "csrf_token()",
    "csrf_hash()",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Unstuck controller contract is incomplete: ' . $expected);
    }
}
foreach ([
    "select('*')",
    'SELECT * FROM ',
    'FOR UPDATE',
    'transBegin()',
    'transCommit()',
    'transRollback()',
    'compensate(',
    "column('characters', 'account')",
    "column('characters', 'online')",
    "query('unstuck_homebind')",
    'RealmConsoleClient',
] as $expected) {
    if (!str_contains($unstuck, $expected)) {
        throw new RuntimeException('Unstuck transaction contract is incomplete: ' . $expected);
    }
}
if (!str_contains($services, 'UnstuckConfiguration') || !str_contains($services, 'UnstuckRequestGuard')) {
    throw new RuntimeException('Unstuck services are not module-discoverable.');
}

$slugs = EmulatorRegistry::slugs();
if (count($slugs) < 22) {
    throw new RuntimeException('The expected emulator set was not loaded.');
}
foreach ($slugs as $slug) {
    $definition = EmulatorRegistry::for($slug);
    if (!$definition->hasQuery('unstuck_homebind')) {
        throw new RuntimeException('Home bind query missing for emulator: ' . $definition->slug);
    }
    $query = $definition->query('unstuck_homebind');
    foreach ([' AS map', ' AS x', ' AS y', ' AS z', 'WHERE guid = ?'] as $expected) {
        if (!str_contains($query, $expected)) {
            throw new RuntimeException('Home bind query is not normalized for emulator: ' . $definition->slug);
        }
    }
    $columns = [
        'guid',
        'account',
        'name',
        'online',
        'position_x',
        'position_y',
        'position_z',
        'orientation',
        'map',
    ];
    foreach ($columns as $column) {
        if (!$definition->hasColumn('characters', $column)) {
            throw new RuntimeException(
                'Unstuck character mapping missing for emulator: ' . $definition->slug . '.' . $column,
            );
        }
    }
}

foreach (['menu_ucp', "'unstuck'", "'permissionModule' => 'unstuck'"] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Unstuck upgrade navigation is incomplete: ' . $expected);
    }
}
foreach (["'unstuck'", "'life-ring'", "'view', 'unstuck'"] as $expected) {
    if (!str_contains($schema, $expected)) {
        throw new RuntimeException('Unstuck fresh-install navigation is incomplete: ' . $expected);
    }
}
if (strcmp($release['databaseMigration'] ?? '', '2026-09-09-000001') < 0) {
    throw new RuntimeException('The release migration level does not include unstuck navigation.');
}

foreach ([
    'credentials: \'same-origin\'',
    'window.Swal.fire',
    'window.confirm',
    'textContent',
    'CSS.escape',
] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Unstuck JavaScript is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'eval(', 'document.write('] as $unsafeSink) {
    if (str_contains($javascript, $unsafeSink)) {
        throw new RuntimeException('Unstuck JavaScript contains an unsafe sink: ' . $unsafeSink);
    }
}
foreach (['@media (max-width:', 'prefers-reduced-motion', '.unstuck-character-grid'] as $expected) {
    if (!str_contains($styles, $expected)) {
        throw new RuntimeException('Unstuck responsive styling is incomplete: ' . $expected);
    }
}

$requiredLanguageKeys = [
    'title',
    'intro',
    'takeMeHome',
    'confirmAction',
    'invalidRequest',
    'emulatorUnsupported',
    'characterMissing',
    'characterOnline',
    'homeLocationMissing',
    'cannotAfford',
    'persistenceFailed',
    'revivedAndMovedHome',
    'movedHome',
    'configPriceVotePoints',
    'configHomeOrientation',
    'manifestName',
    'manifestDescription',
    'permissionView',
    'permissionUse',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/Unstuck.php';
    foreach ($requiredLanguageKeys as $key) {
        if (!is_string($language[$key] ?? null) || trim($language[$key]) === '') {
            throw new RuntimeException('Unstuck translation is missing: ' . $locale . '.' . $key);
        }
    }
}

$source = (string) file_get_contents($module . '/Views/unstuck.tpl');
if (preg_match('/\bnofilter\b|<script\b/i', $source) === 1) {
    throw new RuntimeException('Unstuck Smarty template contains unsafe inline output.');
}
$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-unstuck-' . bin2hex(random_bytes(8));
try {
    $smarty = new SmartyRenderer($compile);
    $output = $smarty->render($module . '/Views', 'unstuck.tpl', [
        'navigation' => [[
            'label' => 'Unstuck',
            'description' => '',
            'url' => '/unstuck',
            'iconClass' => 'fa fa-life-ring',
            'group' => 2,
            'groupStart' => false,
            'active' => true,
        ]],
        'navigationLabel' => 'User panel',
        'csrfName' => 'csrf_test',
        'csrfHash' => 'hash',
        'text' => require $module . '/Language/en/Unstuck.php',
        'realms' => [[
            'realmId' => 1,
            'realmName' => '<Realm>',
            'characters' => [[
                'guid' => 2,
                'name' => '<Character>',
                'raceName' => '<Race>',
                'className' => '<Class>',
                'zoneName' => 'Stormwind',
                'classId' => 1,
                'level' => 60,
                'online' => 0,
                'tooltipUrl' => '/character-tooltip/1/2',
            ]],
        ]],
        'hasCharacters' => true,
        'balance' => ['vp' => 10],
        'price' => 0,
        'submitUrl' => '/unstuck/submit',
        'requestKey' => str_repeat('a', 64),
    ]);
    foreach (['<Realm>', '<Character>', '<Race>', '<Class>'] as $unsafe) {
        if (str_contains($output, $unsafe)) {
            throw new RuntimeException('Unstuck Smarty output was not escaped: ' . $unsafe);
        }
    }
} finally {
    if (is_dir($compile)) {
        foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($compile);
    }
}

echo 'Unstuck module contract passed.' . PHP_EOL;
