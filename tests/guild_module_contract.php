<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;

if (!function_exists('lang')) {
    function lang(string $key, array $arguments = []): string
    {
        return $key;
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$root = __DIR__ . '/..';
$module = $root . '/modules/guild';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$controller = (string) file_get_contents(
    $module . '/Controllers/GuildController.php',
);
$reader = (string) file_get_contents(
    $module . '/Infrastructure/GuildProfileReader.php',
);
$routes = (string) file_get_contents($module . '/Config/Routes.php');

if (($manifest['permissions']['view']['default'] ?? null) !== true || isset($manifest['roles'])) {
    throw new RuntimeException(
        'Guild manifest must retain its view permission without role metadata.',
    );
}
foreach (['permission:guild.view', 'guild/(:num)/(:num)'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException(
            'Guild route contract is missing: ' . $expected,
        );
    }
}
foreach (
    [
        "module_service('guild', 'profileReader')",
        'realmRegistry',
        'wowCatalog',
        'themePageRenderer',
    ] as $expected
) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException(
            'Guild native dependency is missing: ' . $expected,
        );
    }
}
foreach (
    [
        'EmulatorRegistry::for',
        'query(\'get_guild\')',
        'query(\'get_guild_members\')',
        'CACHE_TTL',
        'MAX_MEMBERS',
    ] as $expected
) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException(
            'Guild reader safety or performance contract is missing: ' .
                $expected,
        );
    }
}
foreach (
    [
        'MX_Controller',
        'CI_Model',
        'get_instance()',
        'application/modules',
        'application/assets',
    ] as $legacy
) {
    if (str_contains($controller, $legacy) || str_contains($reader, $legacy)) {
        throw new RuntimeException(
            'Guild native implementation retains a CI3 dependency: ' . $legacy,
        );
    }
}
if (is_file($root . '/application/modules/guild/controllers/Guild.php')) {
    throw new RuntimeException(
        'The legacy Guild module must be removed after native migration.',
    );
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = (string) file_get_contents(
        $module . '/Language/' . $locale . '/Guild.php',
    );
    foreach (
        [
            "['unavailable']",
            'return $lang;',
        ] as $expected
    ) {
        if (!str_contains($language, $expected)) {
            throw new RuntimeException(
                'Guild translations are incomplete for ' .
                    $locale .
                    ': ' .
                    $expected,
            );
        }
    }
}

$compile =
    sys_get_temp_dir() .
    DIRECTORY_SEPARATOR .
    'fusiongen-guild-' .
    bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render(
        $module . '/Views',
        'show.tpl',
        [
            'guild' => [
                'name' => 'Knights',
                'motd' => 'Welcome',
                'memberCount' => 1,
                'realmName' => 'Realm',
                'leaderName' => '', 'createdAt' => '', 'level' => null, 'experience' => null, 'info' => '',
            ],
            'members' => [
                [
                    'name' => 'Player',
                    'race' => 'Human',
                    'class' => 'Warrior',
                    'faction' => 'Alliance',
                    'level' => 80,
                    'rank' => 'Guild Master',
                    'zone' => 'Stormwind',
                    'url' => '/character/1/1',
                    'isLeader' => true,
                ],
            ],
            'text' => [
                'motd' => 'Message of the day',
                'realm' => 'Realm', 'zone' => 'Zone',
                'no_motd' => 'No message',
                'members' => 'Members',
                'leader' => 'Leader',
                'race' => 'Race',
                'class' => 'Class',
                'faction' => 'Faction',
                'level' => 'Level',
                'rank' => 'Rank',
            ],
        ],
    );
    if (
        !str_contains($output, 'Player') ||
        !str_contains($output, '/character/1/1')
    ) {
        throw new RuntimeException(
            'Guild Smarty view did not render the profile data.',
        );
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo "Guild module contract passed.\n";
