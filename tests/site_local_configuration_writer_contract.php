<?php

declare(strict_types=1);

use FusionGen\Installation\FusionConfigurationWriter;

require __DIR__ . '/../app/FusionGen/Configuration/PhpArrayExporter.php';
require __DIR__ . '/../app/FusionGen/Http/RequestBaseUrlDetector.php';
require __DIR__ . '/../app/FusionGen/Installation/FusionConfigurationWriter.php';

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-site-config-' . bin2hex(random_bytes(8));
$path = $directory . DIRECTORY_SEPARATOR . 'fusion.php';
$defaultsPath = __DIR__ . '/../app/Config/fusion.php.dist';
mkdir($directory, 0775, true);

try {
    $writer = new FusionConfigurationWriter($path, $defaultsPath);
    $expected = require $defaultsPath;
    $expected['title'] = 'My FusionGEN';
    $expected['description'] = 'A multi-realm CMS';
    $expected['base_url'] = 'https://example.test/community/';
    $expected['max_expansion'] = 4;
    $writer->write('My FusionGEN', 'A multi-realm CMS', 'https://example.test/community', 4);
    if ((require $path) !== $expected) {
        throw new RuntimeException('Installer configuration must contain every distributed CMS setting.');
    }

    $expected['title'] = 'Replacement';
    $expected['description'] = '';
    $expected['base_url'] = 'https://replacement.example/';
    $expected['max_expansion'] = 0;
    $writer->write('Replacement', '', 'HTTPS://Replacement.Example', 0);
    if ((require $path) !== $expected) {
        throw new RuntimeException('A repeated installer attempt must overwrite CMS settings and allow an empty description.');
    }
    try {
        $writer->write('Invalid', '', 'https://user@example.test/', 4);
        throw new RuntimeException('Installer accepted an unsafe base URL.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() !== 'Fusion base URL is invalid.') {
            throw $exception;
        }
    }
    foreach ([-1, 12] as $expansion) {
        try {
            $writer->write('Invalid', '', 'https://example.test/', $expansion);
            throw new RuntimeException('Installer accepted an invalid account expansion.');
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() !== 'Fusion account expansion is invalid.') {
                throw $exception;
            }
        }
    }
    if ((require $path) !== $expected) {
        throw new RuntimeException('Invalid settings must leave the existing configuration intact.');
    }

    echo "Site local configuration writer contract passed.\n";
} finally {
    if (is_file($path)) {
        unlink($path);
    }
    if (is_dir($directory)) {
        rmdir($directory);
    }
}
