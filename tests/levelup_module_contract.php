<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Rendering\SmartyRenderer;
use Modules\Levelup\Infrastructure\LevelupConfiguration;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$module = $root . '/modules/levelup';
require_once $module . '/Infrastructure/LevelupConfiguration.php';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$controller = (string) file_get_contents($module . '/Controllers/LevelupController.php');
$levelup = (string) file_get_contents($module . '/Services/LevelupService.php');
$javascript = (string) file_get_contents($module . '/Assets/js/levelup.js');
$styles = (string) file_get_contents($module . '/Assets/css/levelup.css');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-07-000003_AddLevelupNavigation.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$release = json_decode(
    (string) file_get_contents($root . '/fusiongen.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
$settings = require $module . '/Config/Levelup.php';
$fields = require $module . '/Config/Configuration.php';
$configuration = new LevelupConfiguration($settings);

if (isset($manifest['configuration'])) {
    throw new RuntimeException('Levelup configuration must not be stored in the manifest.');
}
foreach (['view', 'use'] as $permission) {
    if (
        ($manifest['permissions'][$permission]['default'] ?? null) !== true
    ) {
        throw new RuntimeException('Levelup ACL metadata is incomplete: ' . $permission);
    }
}
foreach ([
    'level_prices',
    'expansion_level_caps',
    'request_ttl_seconds',
    'lock_wait_seconds',
] as $field) {
    if (($fields[$field]['file'] ?? null) !== 'Config/Levelup.php' || !array_key_exists($field, $settings)) {
        throw new RuntimeException('Operator-editable levelup configuration is incomplete: ' . $field);
    }
}
if (
    $configuration->price(60, 0) !== 5
    || $configuration->price(70, 0) !== null
    || $configuration->plansFor(59, 0) !== [['level' => 60, 'price' => 5]]
) {
    throw new RuntimeException('Levelup prices or expansion caps are not enforced server-side.');
}
foreach ([
    "'levelup'",
    "'levelup/submit'",
    'permission:levelup.view',
    'permission:levelup.use',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Levelup route contract is incomplete: ' . $expected);
    }
}
if (str_contains($routes, "get('levelup/submit") || str_contains($controller, '$_POST')) {
    throw new RuntimeException('Levelup mutations must use a CI4 POST route and request API.');
}
foreach ([
    'validateData(',
    "module_service('ucp', 'characters')",
    "module_service('ucp', 'pages')",
    'renderModule(',
    "setHeader('Cache-Control', 'no-store, private')",
    'csrf_token()',
    'csrf_hash()',
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Levelup controller contract is incomplete: ' . $expected);
    }
}
if (str_contains($controller, "getPost('price')") || str_contains($controller, "getPost(\"price\")")) {
    throw new RuntimeException('Levelup pricing must never be accepted from the browser.');
}
foreach ([
    "select('*')",
    'SELECT * FROM ',
    'FOR UPDATE',
    'GET_LOCK',
    'RELEASE_LOCK',
    'transBegin()',
    'transCommit()',
    'transRollback()',
    'refund(',
    "column('characters', 'account')",
    "column('characters', 'online')",
    "column('characters', 'level')",
    'levelCommand(',
    'RealmConsoleClient',
] as $expected) {
    if (!str_contains($levelup, $expected)) {
        throw new RuntimeException('Levelup transaction contract is incomplete: ' . $expected);
    }
}
if (!str_contains($services, 'LevelupConfiguration') || !str_contains($services, 'LevelupRequestGuard')) {
    throw new RuntimeException('Levelup services are not module-discoverable.');
}

$slugs = EmulatorRegistry::slugs();
if (count($slugs) < 22) {
    throw new RuntimeException('The expected emulator set was not loaded.');
}
foreach ($slugs as $slug) {
    $definition = EmulatorRegistry::for($slug);
    foreach (['guid', 'account', 'name', 'online', 'level'] as $column) {
        if (!$definition->hasColumn('characters', $column)) {
            throw new RuntimeException(
                'Levelup character mapping missing for emulator: ' . $definition->slug . '.' . $column,
            );
        }
    }
    $command = $definition->console->levelCommand('Tester', 40, 60);
    if (!str_ends_with($command, $definition->console->characterLevelUsesDelta ? ' 20' : ' 60')) {
        throw new RuntimeException('Levelup console command mode is invalid: ' . $definition->slug);
    }
}

foreach (['menu_ucp', "'levelup'", "'permissionModule' => 'levelup'"] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Levelup upgrade navigation is incomplete: ' . $expected);
    }
}
foreach (["'levelup'", "'level-up'", "'view', 'levelup'"] as $expected) {
    if (!str_contains($schema, $expected)) {
        throw new RuntimeException('Levelup fresh-install navigation is incomplete: ' . $expected);
    }
}
if (strcmp($release['databaseMigration'] ?? '', '2026-09-09-000001') < 0) {
    throw new RuntimeException('The release migration level does not include levelup navigation.');
}

foreach ([
    "credentials: 'same-origin'",
    'window.Swal.fire',
    'window.confirm',
    'textContent',
    'CSS.escape',
] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Levelup JavaScript is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'eval(', 'document.write('] as $unsafeSink) {
    if (str_contains($javascript, $unsafeSink)) {
        throw new RuntimeException('Levelup JavaScript contains an unsafe sink: ' . $unsafeSink);
    }
}
foreach (['@media (max-width:', 'prefers-reduced-motion', '.levelup-character-grid'] as $expected) {
    if (!str_contains($styles, $expected)) {
        throw new RuntimeException('Levelup responsive styling is incomplete: ' . $expected);
    }
}

$requiredLanguageKeys = [
    'title',
    'intro',
    'purchase',
    'confirmAction',
    'invalidRequest',
    'emulatorUnsupported',
    'characterMissing',
    'characterOnline',
    'invalidPlan',
    'cannotAfford',
    'consoleUnavailable',
    'commandNotApplied',
    'persistenceFailed',
    'completed',
    'configLevelPrices',
    'configExpansionLevelCaps',
    'manifestName',
    'manifestDescription',
    'permissionView',
    'permissionUse',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/Levelup.php';
    foreach ($requiredLanguageKeys as $key) {
        if (!is_string($language[$key] ?? null) || trim($language[$key]) === '') {
            throw new RuntimeException('Levelup translation is missing: ' . $locale . '.' . $key);
        }
    }
}

$source = (string) file_get_contents($module . '/Views/levelup.tpl');
if (preg_match('/\bnofilter\b|<script\b/i', $source) === 1) {
    throw new RuntimeException('Levelup Smarty template contains unsafe inline output.');
}
$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-levelup-' . bin2hex(random_bytes(8));
try {
    $smarty = new SmartyRenderer($compile);
    $output = $smarty->render($module . '/Views', 'levelup.tpl', [
        'navigation' => [[
            'label' => 'Level up',
            'description' => '',
            'url' => '/levelup',
            'iconClass' => 'fa fa-level-up',
            'group' => 2,
            'groupStart' => false,
            'active' => true,
        ]],
        'navigationLabel' => 'User panel',
        'csrfName' => 'csrf_test',
        'csrfHash' => 'hash',
        'text' => require $module . '/Language/en/Levelup.php',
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
                'level' => 40,
                'online' => 0,
                'tooltipUrl' => '/character-tooltip/1/2',
                'hasPlans' => true,
                'plans' => [['level' => 60, 'price' => 5]],
            ]],
        ]],
        'hasCharacters' => true,
        'balance' => ['dp' => 10],
        'submitUrl' => '/levelup/submit',
        'requestKey' => str_repeat('a', 64),
    ]);
    foreach (['<Realm>', '<Character>', '<Race>', '<Class>'] as $unsafe) {
        if (str_contains($output, $unsafe)) {
            throw new RuntimeException('Levelup Smarty output was not escaped: ' . $unsafe);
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

echo 'Levelup module contract passed.' . PHP_EOL;
