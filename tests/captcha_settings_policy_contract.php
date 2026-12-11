<?php
declare(strict_types=1);

use Modules\Admin\Services\CaptchaSettingsPolicy;
use FusionGen\Settings\LocalSettingsWriter;
require __DIR__ . '/../modules/admin/Services/CaptchaSettingsPolicy.php';
require __DIR__ . '/../app/FusionGen/Settings/LocalSettingsWriter.php';
require __DIR__ . '/../app/FusionGen/Configuration/PhpArrayExporter.php';
define('APPPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
$directory = sys_get_temp_dir() . '/fusiongen-captcha-settings-' . bin2hex(random_bytes(6));
mkdir($directory, 0700);
$sitePath = $directory . '/fusion.php'; $mailPath = $directory . '/mail.php';
$defaults = require __DIR__ . '/../app/Config/fusion.php.dist';
try {
    $writer = new LocalSettingsWriter($sitePath, $mailPath, $defaults, ['debug' => false, 'password' => 'existing-secret']);
    foreach (['fusion_captcha', 'inbuilt', 'recaptcha_v2', 'recaptcha_v3', 'turnstile'] as $provider) {
        $input = ['captcha_provider' => $provider, 'use_captcha' => '1', 'captcha_attempts' => '3', 'block_attempts' => '8', 'block_duration' => '15',
            'captcha_theme' => 'dark', 'recaptcha_site_key' => 'recaptcha-site', 'recaptcha_secret_key' => 'recaptcha-secret',
            'turnstile_site_key' => 'turnstile-site', 'turnstile_secret_key' => 'turnstile-secret', 'recaptcha_minimum_score' => '60',
            'fusion_captcha_difficulty' => '16', 'fusion_captcha_challenge_ttl' => '120', 'fusion_captcha_token_ttl' => '90',
            'fusion_captcha_challenges_per_minute' => '10', 'fusion_captcha_redeems_per_minute' => '20', 'unexpected' => 'discard'];
        $writer->updateSite(['recaptcha_site_key' => 'saved-site', 'recaptcha_secret_key' => 'saved-secret', 'turnstile_site_key' => 'saved-turnstile', 'fusion_captcha_difficulty' => 17]);
        $before = require $sitePath;
        $values = CaptchaSettingsPolicy::values($input);
        $writer->updateSite($values); $after = require $sitePath;
        foreach ($before as $key => $value) {
            if (!array_key_exists($key, $values) && $after[$key] !== $value) throw new RuntimeException('Inactive provider data changed: ' . $provider . '/' . $key);
        }
        if (array_keys($values) !== CaptchaSettingsPolicy::fields($provider) || $after['use_captcha'] !== true || $after['block_duration'] !== 15) throw new RuntimeException('Provider allowlist or types failed.');
    }
    $writer->updateMail(['password' => 'existing-secret']);
    $writer->updateMail(['debug' => true, 'password' => '']);
    $mail = require $mailPath;
    if ($mail['debug'] !== true || $mail['password'] !== 'existing-secret') throw new RuntimeException('Debug toggle must preserve password.');
    $writer->updateMail(['debug' => false, 'password' => '']);
    if ((require $mailPath)['debug'] !== false) throw new RuntimeException('Debug cannot be disabled.');
    $controller = file_get_contents(__DIR__ . '/../modules/admin/Controllers/SettingsAdminController.php');
    if (!str_contains($controller, '$rules = array_intersect_key($rules, $activeFields);')) throw new RuntimeException('Inactive provider rules must not block submission.');
    echo "CAPTCHA settings policy passed: all five providers, scoped validation/writes, preserved inactive keys and mail debug persistence.\n";
} finally {
    foreach ([$sitePath, $mailPath] as $path) if (is_file($path)) unlink($path);
    rmdir($directory);
}
