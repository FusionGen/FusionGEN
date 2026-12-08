<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$module = $root . '/modules/armory';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);

if (($manifest['name'] ?? null) !== 'Armory.manifestName') {
    throw new RuntimeException('Shared Armory assets require their own native module manifest.');
}
foreach (['Assets/images/avatars/default.gif', 'Assets/images/renderer/face/1_0.png', 'Assets/images/armory/default/head.gif', 'Assets/images/misc/bg_alliance_complete.png', 'Assets/images/misc/bg_horde_complete.png'] as $asset) {
    if (!is_file($module . '/' . $asset)) {
        throw new RuntimeException('Shared Armory asset is missing: ' . $asset);
    }
}
foreach (['application/assets/images/avatars', 'application/assets/images/renderer/face', 'application/assets/images/armory/default'] as $legacy) {
    if (is_dir($root . '/' . $legacy)) {
        throw new RuntimeException('Shared Armory assets must not remain in the CI3 public tree.');
    }
}

echo "Armory asset owner contract passed.\n";
