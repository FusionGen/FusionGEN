<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;

if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return $key;
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-teleport-smarty-' . bin2hex(random_bytes(8));
$views = __DIR__ . '/../modules/teleport/Views';
$text = require __DIR__ . '/../modules/teleport/Language/en/Teleport.php';
$renderer = new SmartyRenderer($compile);
$adminStyles = (string) file_get_contents(__DIR__ . '/../modules/teleport/Assets/css/admin.css');
$adminForm = (string) file_get_contents($views . '/admin_form.tpl');

if (!str_contains($adminStyles, 'align-items: start;')
    || !str_contains($adminForm, 'form-text admin-help')
) {
    throw new RuntimeException('Teleport price fields must not stretch beside their help text.');
}

try {
    $public = $renderer->render($views, 'teleport.tpl', [
        'navigation' => [['url' => '/ucp', 'active' => true, 'label' => 'UCP']],
        'navigationLabel' => 'Navigation',
        'characters' => [[
            'realmId' => 1,
            'realmName' => 'Realm',
            'characters' => [[
                'guid' => 1,
                'name' => '<unsafe-character>',
                'raceName' => 'Human',
                'className' => 'Mage',
                'level' => 80,
                'online' => false,
                'faction' => 1,
                'gold' => 50,
                'zoneName' => 'Stormwind',
            ]],
        ]],
        'locationSections' => [['id' => 'fixture', 'label' => 'Locations', 'locations' => [[
            'id' => 1,
            'name' => '<unsafe-location>',
            'description' => '<script>bad</script>',
            'realm' => 1,
            'required_faction' => 0,
            'requiredLevel' => 1,
            'currency' => 'gold',
            'cost' => 10,
        ]]]],
        'hasCharacters' => true,
        'hasLocations' => true,
        'points' => ['vp' => 5, 'dp' => 10],
        'submitUrl' => '/teleport/submit',
        'requestKey' => str_repeat('a', 64),
        'csrfName' => 'csrf_token',
        'csrfHash' => '<unsafe-token>',
        'text' => $text,
    ]);
    foreach (['&lt;unsafe-character&gt;', '&lt;unsafe-location&gt;', '&lt;script&gt;bad&lt;/script&gt;', '&lt;unsafe-token&gt;'] as $escaped) {
        if (!str_contains($public, $escaped)) {
            throw new RuntimeException('Teleport Smarty output did not escape: ' . $escaped);
        }
    }

    $renderer->render($views, 'admin_index.tpl', [
        'locations' => [[
            'name' => 'Stormwind',
            'description' => 'Capital',
            'realmName' => 'Realm',
            'sectionLabel' => 'Classic', 'mapLabel' => 'Eastern Kingdoms', 'requiredLevel' => 1,
            'priceLabel' => 'Free',
            'factionLabel' => 'Alliance',
            'editUrl' => '/edit',
            'deleteUrl' => '/delete',
        ]],
        'hasLocations' => true,
        'canAdd' => true,
        'canEdit' => true,
        'canRemove' => true,
        'createUrl' => '/new',
        'csrfName' => 'csrf_token',
        'csrfHash' => 'token',
        'notice' => '',
        'text' => $text,
    ]);
    $renderer->render($views, 'admin_form.tpl', [
        'heading' => 'Edit',
        'action' => '/save',
        'indexUrl' => '/index',
        'input' => [
            'name' => 'Stormwind', 'description' => '', 'realm' => '1',
            'x' => '1', 'y' => '2', 'z' => '3', 'orientation' => '4',
            'map_id' => '0', 'price_type' => 'free', 'price' => '0',
            'required_faction' => '0', 'expansion' => '0', 'required_level' => '1',
        ],
        'errors' => [],
        'hasErrors' => false,
        'realms' => [['id' => 1, 'name' => 'Realm', 'selected' => true, 'expansion' => 2]],
        'hasRealms' => true,
        'priceTypes' => [['value' => 'free', 'label' => 'Free', 'selected' => true]],
        'factions' => [['value' => 0, 'label' => 'Both', 'selected' => true]],
        'locales' => ['en', 'fr', 'es', 'ro', 'de'],
        'isEdit' => true,
        'csrfName' => 'csrf_token',
        'csrfHash' => 'token',
        'text' => $text,
    ]);

    echo 'Teleport Smarty contract passed.' . PHP_EOL;
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}
