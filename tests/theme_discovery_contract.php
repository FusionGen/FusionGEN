<?php

declare(strict_types=1);

use FusionGen\Themes\ThemeDiscovery;
use Tests\Support\AcceptingManifestValidator;

require __DIR__ . '/../app/FusionGen/Packages/PackageType.php';
require __DIR__ . '/../app/FusionGen/Packages/ManifestValidator.php';
require __DIR__ . '/../app/FusionGen/Themes/ThemeDiscovery.php';
require __DIR__ . '/Support/AcceptingManifestValidator.php';

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-themes-' . bin2hex(random_bytes(8));
$theme = $root . DIRECTORY_SEPARATOR . 'default';

try {
    mkdir($theme, 0775, true);
    file_put_contents($theme . DIRECTORY_SEPARATOR . 'manifest.json', '{"name":"Default"}');
    $validator = new AcceptingManifestValidator();
    $themes = (new ThemeDiscovery($root, $validator))->discover();

    if (count($themes) !== 1 || $themes[0]['slug'] !== 'default' || $themes[0]['manifest']['name'] !== 'Default' || count($validator->validations) !== 1) {
        throw new RuntimeException('Theme discovery contract failed.');
    }

    echo "Theme discovery contract passed.\n";
} finally {
    unlink($theme . DIRECTORY_SEPARATOR . 'manifest.json');
    rmdir($theme);
    rmdir($root);
}
