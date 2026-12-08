<?php

declare(strict_types=1);

use FusionGen\Settings\LocalSettingsWriter;

require __DIR__ . '/../app/FusionGen/Configuration/PhpArrayExporter.php';
require __DIR__ . '/../app/FusionGen/Settings/LocalSettingsWriter.php';

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-settings-' . bin2hex(random_bytes(8));
$sitePath = $directory . DIRECTORY_SEPARATOR . 'fusion.php';
$mailPath = $directory . DIRECTORY_SEPARATOR . 'mail.php';
define('APPPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);

try {
    mkdir($directory, 0700, true);
    $writer = new LocalSettingsWriter(
        $sitePath,
        $mailPath,
        [
            'base_url' => 'https://example.test/',
            'title' => 'FusionGEN',
            'description' => '',
            'cache_enabled' => false,
            'recaptcha_secret_key' => '',
            'turnstile_secret_key' => '',
        ],
        ['host' => '', 'password' => '', 'port' => 25],
    );
    $writer->updateSite(['title' => 'Native FusionGEN', 'cache_enabled' => true, 'unexpected' => 'discarded']);
    $site = require $sitePath;
    if (str_contains((string) file_get_contents($sitePath), 'array (')) {
        throw new RuntimeException('Generated local settings must use short array syntax.');
    }
    if ($site !== [
        'base_url' => 'https://example.test/',
        'title' => 'Native FusionGEN',
        'description' => '',
        'cache_enabled' => true,
        'recaptcha_secret_key' => '',
        'turnstile_secret_key' => '',
    ]) {
        throw new RuntimeException('Site configuration must be atomically written from an allowlist.');
    }
    $writer->updateSite([
        'recaptcha_secret_key' => 'recaptcha_secret',
        'turnstile_secret_key' => 'turnstile_secret',
    ]);
    $writer->updateSite([
        'recaptcha_secret_key' => '',
        'turnstile_secret_key' => '',
    ]);
    $site = require $sitePath;
    if (
        ($site['recaptcha_secret_key'] ?? null) !== 'recaptcha_secret'
        || ($site['turnstile_secret_key'] ?? null) !== 'turnstile_secret'
    ) {
        throw new RuntimeException('CAPTCHA secret keys must be preserved when empty fields are submitted.');
    }

    $writer->updateMail(['host' => 'mail.example.test', 'password' => 'secret', 'port' => 587]);
    $writer->updateMail(['host' => 'mail.changed.test', 'password' => '', 'port' => 465]);
    $mail = require $mailPath;
    if (($mail['host'] ?? null) !== 'mail.changed.test' || ($mail['password'] ?? null) !== 'secret' || ($mail['port'] ?? null) !== 465) {
        throw new RuntimeException('SMTP passwords must be preserved when an edit submits an empty password field.');
    }
    $source = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Settings/LocalSettingsWriter.php');
    if (!str_contains($source, '@chmod($path, 0600)')) {
        throw new RuntimeException('Local SMTP configuration must request owner-only permissions.');
    }

    echo 'Local settings writer contract passed.' . PHP_EOL;
} finally {
    foreach ([$sitePath, $mailPath] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
    if (is_dir($directory)) {
        rmdir($directory);
    }
}
