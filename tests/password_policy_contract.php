<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$definition = (string) file_get_contents(
    $root . '/app/FusionGen/Emulators/EmulatorAccountDefinition.php',
);
$policy = (string) file_get_contents(
    $root . '/app/FusionGen/Authentication/AuthenticationPasswordPolicy.php',
);
$services = (string) file_get_contents($root . '/app/Config/Services.php');

foreach (['maximumPasswordLength = 16', 'maximumPasswordLength < 1'] as $expected) {
    if (!str_contains($definition, $expected)) {
        throw new RuntimeException(
            'Emulator password-boundary metadata is incomplete: ' . $expected,
        );
    }
}
foreach (['SAFE_MAXIMUM_LENGTH = 16', 'accountCredentials', 'maximumPasswordLength'] as $expected) {
    if (!str_contains($policy, $expected)) {
        throw new RuntimeException(
            'Authentication password policy is incomplete: ' . $expected,
        );
    }
}
if (!str_contains($services, 'function authenticationPasswordPolicy')) {
    throw new RuntimeException('Authentication password policy is not a CI4 service.');
}

$controllers = [
    $root . '/modules/auth/Controllers/AuthController.php',
    $root . '/modules/auth/Controllers/PasswordRecoveryController.php',
    $root . '/modules/register/Controllers/RegisterController.php',
    $root . '/modules/ucp/Controllers/SettingsController.php',
    $root . '/modules/ucp/Controllers/SecurityController.php',
];
foreach ($controllers as $controller) {
    $source = (string) file_get_contents($controller);
    if (!str_contains($source, 'passwordPolicy->maximumLength()')) {
        throw new RuntimeException(
            'A credential form bypasses the emulator password policy: ' . $controller,
        );
    }
    if (str_contains($source, 'max_length[128]')) {
        throw new RuntimeException(
            'A credential form still permits unsafe 128-character game passwords: '
            . $controller,
        );
    }
}

$templates = [
    $root . '/modules/auth/Views/login.tpl',
    $root . '/modules/auth/Views/password_reset.tpl',
    $root . '/modules/register/Views/register.tpl',
    $root . '/modules/ucp/Views/settings.tpl',
    $root . '/modules/ucp/Views/security.tpl',
    $root . '/themes/default/modules/auth/login.tpl',
    $root . '/themes/default/modules/register/register.tpl',
];
foreach ($templates as $template) {
    if (!str_contains(
        (string) file_get_contents($template),
        'maxlength="{$passwordMaximumLength}"',
    )) {
        throw new RuntimeException(
            'A credential template bypasses the emulator password policy: ' . $template,
        );
    }
}

echo 'Password policy contract passed.' . PHP_EOL;
