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
$module = $root . '/modules/profile';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$controller = (string) file_get_contents(
    $module . '/Controllers/ProfileController.php',
);
$reader = (string) file_get_contents(
    $module . '/Infrastructure/AccountProfileReader.php',
);
$routes = (string) file_get_contents($module . '/Config/Routes.php');

if (
    ($manifest['permissions']['view']['default'] ?? null) !== true ||
    ($manifest['permissions']['viewCharInfos']['default'] ?? null) !== false
) {
    throw new RuntimeException(
        'Profile manifest must retain public profiles and protected character details.',
    );
}
foreach (
    ['permission:profile.view', "get('profile'", "get('profile/(:num)'"] as $expected
) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException(
            'Profile routes are incomplete: ' . $expected,
        );
    }
}
foreach (
    [
        "module_service('profile', 'reader')",
        "new Permission('profile', 'viewCharInfos')",
        'IdentityService',
        'WowCatalog',
        "syncEnabled('profile')",
    ] as $expected
) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException(
            'Profile controller dependency or privacy gate is missing: ' .
                $expected,
        );
    }
}
foreach (
    [
        'EmulatorRegistry::for',
        'query(\'get_account_id\')',
        'definition->column(\'characters\', \'account\')',
        'CACHE_TTL',
        'acl_account_groups',
        'preg_match',
        'config(Authentication::class)->realmId',
        'MAX_CHARACTERS_PER_REALM',
    ] as $expected
) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException(
            'Profile reader safety or cache contract is missing: ' . $expected,
        );
    }
}
if (!str_contains($controller, '(?:rookie_avatar|staff)_')) {
    throw new RuntimeException('Profile controller must accept both shipped avatar naming conventions.');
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
            'Profile native implementation retains a CI3 dependency: ' .
                $legacy,
        );
    }
}
if (is_file($root . '/application/modules/profile/controllers/Profile.php')) {
    throw new RuntimeException(
        'The legacy Profile module must be removed after native migration.',
    );
}
if (
    !is_file($module . '/Assets/images/avatar/rookie_avatar_1.jpg')
    || !is_file($module . '/Assets/images/avatar/staff_21.gif')
    || is_dir($root . '/application/assets/images/avatar')
) {
    throw new RuntimeException(
        'Profile avatar assets must be native module assets, not CI3 public assets.',
    );
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = (string) file_get_contents(
        $module . '/Language/' . $locale . '/Profile.php',
    );
    foreach (
        [
            "['unavailable']",
            'return $lang;',
        ] as $expected
    ) {
        if (!str_contains($language, $expected)) {
            throw new RuntimeException(
                'Profile translations are incomplete for ' .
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
    'fusiongen-profile-' .
    bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render(
        $module . '/Views',
        'show.tpl',
        [
            'account' => [
                'nickname' => 'Player',
                'status' => 'Active',
                'memberSince' => '2026-01-01',
                'location' => 'Azeroth',
                'groups' => ['Player'],
                'groupNames' => 'Player',
                'avatarUrl' => '',
            ],
            'realms' => [
                [
                    'realmName' => 'Realm',
                    'characters' => [
                        [
                            'name' => 'Character',
                            'race' => 'Human',
                            'class' => 'Warrior', 'zone' => 'Stormwind',
                            'level' => 80,
                            'online' => true,
                            'money' => [
                                'gold' => 1,
                                'silver' => 2,
                                'copper' => 3,
                            ],
                            'url' => '/character/1/1',
                        ],
                    ],
                ],
            ],
            'showCharInfos' => false,
            'text' => [
                'name' => 'Name',
                'nickname' => 'Nickname',
                'location' => 'Location',
                'account_status' => 'Status',
                'member_since' => 'Since',
                'account_rank' => 'Rank',
                'characters' => 'Characters',
                'race' => 'Race',
                'class' => 'Class', 'zone' => 'Zone',
                'level' => 'Level',
                'money' => 'Money',
                'gold' => 'gold',
                'silver' => 'silver',
                'copper' => 'copper',
                'online' => 'Online',
                'offline' => 'Offline',
                'view' => 'View',
            ],
        ],
    );
    if (
        !str_contains($output, 'Character') ||
        str_contains($output, '1 gold')
    ) {
        throw new RuntimeException(
            'Profile Smarty view must render characters without protected money by default.',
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

echo "Profile module contract passed.\n";
