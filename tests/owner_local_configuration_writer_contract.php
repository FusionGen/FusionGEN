<?php

declare(strict_types=1);

use FusionGen\Installation\OwnerConfigurationWriter;

require __DIR__ . '/../app/FusionGen/Configuration/PhpArrayExporter.php';
require __DIR__ . '/../app/FusionGen/Installation/OwnerConfigurationWriter.php';

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-owner-config-' . bin2hex(random_bytes(8));
$path = $directory . DIRECTORY_SEPARATOR . 'owner-config.php';
mkdir($directory, 0775, true);

try {
    $writer = new OwnerConfigurationWriter($path);
    $writer->write(12, 'Administrator');
    $owner = require $path;
    if ($owner !== ['accountId' => 12, 'username' => 'Administrator']) {
        throw new RuntimeException('Owner local configuration must retain only the selected identity.');
    }

    $writer->write(13, 'OtherOwner');
    $replacement = require $path;
    if ($replacement !== ['accountId' => 13, 'username' => 'OtherOwner']) {
        throw new RuntimeException('A repeated installer attempt must overwrite the owner configuration.');
    }

    echo "Owner local configuration writer contract passed.\n";
} finally {
    if (is_file($path)) {
        unlink($path);
    }
    if (is_dir($directory)) {
        rmdir($directory);
    }
}
