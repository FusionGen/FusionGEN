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
$module = $root . '/modules/armory';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$controller = (string) file_get_contents(
    $module . '/Controllers/ArmoryController.php',
);
$reader = (string) file_get_contents(
    $module . '/Infrastructure/ArmorySearchReader.php',
);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$view = (string) file_get_contents($module . '/Views/index.tpl');
$javascript = (string) file_get_contents($module . '/Assets/js/search.js');

if (($manifest['permissions']['view']['default'] ?? null) !== true || isset($manifest['roles'])) {
    throw new RuntimeException(
        'Armory manifest must retain its public view permission without role metadata.',
    );
}
if (!str_contains($routes, 'permission:armory.view')) {
    throw new RuntimeException(
        'Armory routes must be protected by the module permission.',
    );
}
foreach (
    [
        'MX_Controller',
        'get_instance()',
        'application/modules',
        'application/assets',
    ] as $legacy
) {
    if (str_contains($controller, $legacy) || str_contains($reader, $legacy)) {
        throw new RuntimeException(
            'Armory native implementation retains a CI3 dependency: ' . $legacy,
        );
    }
}
foreach (
    [
        'validateData',
        'min_length[2]',
        'max_length[100]',
        'in_list[characters,guilds,items]',
        'PAGE_SIZE',
        'MAX_OFFSET',
        'CACHE_TTL',
        "module_service('armory', 'search')",
    ] as $expected
) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException(
            'Armory controller safety or performance contract is missing: ' .
                $expected,
        );
    }
}
foreach (
    [
        'match ($type)',
        'LIMIT ? OFFSET ?',
        'EmulatorRegistry::for',
        'definition->table(\'guild\')',
        'InvalidArgumentException',
        'expansion > 4',
        "ESCAPE \\'!\\'",
        "str_replace(['!', '%', '_']",
    ] as $expected
) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException(
            'Armory reader contract is missing: ' . $expected,
        );
    }
}
if (!str_contains($javascript, 'textContent') || str_contains($javascript, 'innerHTML')) {
    throw new RuntimeException(
        'Armory AJAX view must use DOM text output without innerHTML.',
    );
}
if (is_file($root . '/application/modules/armory/controllers/Armory.php')) {
    throw new RuntimeException(
        'The legacy Armory module must be removed after its native CI4 migration.',
    );
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = (string) file_get_contents(
        $module . '/Language/' . $locale . '/Armory.php',
    );
    foreach (
        [
            "['no_results']",
            "['search_unavailable']",
            'return $lang;',
        ] as $expected
    ) {
        if (!str_contains($language, $expected)) {
            throw new RuntimeException(
                'Armory translation is incomplete for ' .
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
    'fusiongen-armory-' .
    bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render(
        $module . '/Views',
        'index.tpl',
        [
            'searchUrl' => '/armory/search',
            'realms' => [['id' => 1, 'name' => 'Realm']],
            'text' => [
                'title' => 'Armory',
                'placeholder' => 'Search',
                'search' => 'Search',
                'characters' => 'Characters',
                'guilds' => 'Guilds',
                'items' => 'Items',
                'empty' => 'Empty',
                'unavailable' => 'Unavailable',
            ],
        ],
    );
    if (
        !str_contains($output, 'armory-search') ||
        !str_contains($output, 'data-empty="Empty"')
    ) {
        throw new RuntimeException(
            'Armory Smarty view did not render its AJAX search form.',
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

echo "Armory module contract passed.\n";
