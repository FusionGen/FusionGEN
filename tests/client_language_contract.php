<?php

declare(strict_types=1);

use FusionGen\Localization\ClientLanguageRegistry;
use FusionGen\Localization\LanguagePhrase;

if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return 'translated:' . $key;
    }
}

require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Localization/ClientLanguageRegistry.php';

if (LanguagePhrase::key('show', 'store') !== 'Store.show') {
    throw new RuntimeException('Legacy phrase/file arguments must map to a CI4 language key.');
}
$registry = new ClientLanguageRegistry();
$registry->register('show', 'store');
$phrases = json_decode($registry->json(), true, 8, JSON_THROW_ON_ERROR);
if ($phrases !== ['Store' => ['show' => 'translated:Store.show']]) {
    throw new RuntimeException('clientLang registry must expose only registered translated phrases.');
}

$common = (string) file_get_contents(__DIR__ . '/../app/Common.php');
$renderer = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php');
if (!str_contains($common, "function clientLang(string \$id, string \$file = 'Main')") || !str_contains($renderer, "registerPlugin(Smarty::PLUGIN_FUNCTION, 'lang'")) {
    throw new RuntimeException('Controller clientLang and Smarty lang compatibility APIs are required.');
}

echo "Client language compatibility contract passed.\n";
