<?php

declare(strict_types=1);

$controller = (string) file_get_contents(__DIR__ . '/../modules/admin/Controllers/SettingsAdminController.php');
$routes = (string) file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
$template = (string) file_get_contents(__DIR__ . '/../modules/admin/Views/settings_index.tpl');
$site = (string) file_get_contents(__DIR__ . '/../app/Config/Site.php');
$mail = (string) file_get_contents(__DIR__ . '/../app/Config/MailSettings.php');

foreach ([
    'validateData($input, $rules)',
    'LocalSettingsWriter',
    'AccountExpansionUpdater',
    'MailSettings',
    'MailSettings',
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Settings administration must use native validation and local configuration: ' . $expected);
    }
}
foreach ([
    'permission:admin.manage_settings',
    "post('admin/settings/website'",
    "post('admin/settings/mail'",
    "post('admin/settings/security'",
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Settings administration route lacks its CI4 authorization contract: ' . $expected);
    }
}
foreach (['{$csrfName}', '{$csrfHash}', 'type="password"', "{lang('settingsHeading', 'admin')}"] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Settings Smarty view lacks CSRF, translated labels or secure SMTP input.');
    }
}
foreach (['cacheEnabled', 'useCaptcha', 'maxExpansion', 'itemDataApi'] as $expected) {
    if (!str_contains($site, $expected)) {
        throw new RuntimeException('CMS local configuration is missing a migrated setting: ' . $expected);
    }
}
foreach (['mail.php', 'useOwnSmtpSettings', 'password'] as $expected) {
    if (!str_contains($mail, $expected)) {
        throw new RuntimeException('SMTP configuration must remain in a separate local PHP file: ' . $expected);
    }
}

echo 'Admin settings module contract passed.' . PHP_EOL;
