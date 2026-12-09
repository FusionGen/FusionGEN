<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;

require __DIR__ . '/../vendor/autoload.php';

function lang(string $key): string
{
    $name = explode('.', $key, 2)[1] ?? $key;
    return $GLOBALS['installerPhrases'][$name] ?? $key;
}

defined('WRITEPATH') || define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
$root = dirname(__DIR__);
$compile = sys_get_temp_dir() . '/fusiongen-placeholder-test-' . bin2hex(random_bytes(8));
$renderer = new SmartyRenderer($compile);
$common = [
    'locale' => 'en', 'pageTitle' => 'Install', 'bootstrapCssUrl' => '/bootstrap.css',
    'installerCssUrl' => '/installer.css', 'languageUrl' => '/install', 'languages' => [],
    'stepCounter' => '1/7', 'currentStep' => 1, 'stepCount' => 7, 'steps' => [],
    'bootstrapJsUrl' => '/bootstrap.js', 'installerJsUrl' => '/installer.js',
    'errors' => [], 'hasErrors' => false, 'csrfName' => 'csrf_test', 'csrfHash' => 'test-token',
];
$connection = ['label' => 'Database', 'hostname' => '', 'port' => '3306',
    'username' => '', 'password' => '', 'database' => ''];
$realmInput = ['realm_name' => '', 'hostname' => '', 'cap' => '100', 'expansion' => '2',
    'emulator' => '', 'realm_port' => '8085', 'console_username' => '',
    'console_password' => '', 'console_port' => ''];
foreach (['char', 'world'] as $prefix) {
    foreach (['hostname', 'username', 'password', 'database', 'port'] as $field) {
        $realmInput[$prefix . '_' . $field] = $field === 'port' ? '3306' : '';
    }
}
$pages = [
    'database' => ['connections' => ['cms' => $connection, 'account' => $connection],
        'databaseUrl' => '/install/database', 'upgradeUrl' => '/install/upgrade'],
    'realms' => ['available' => true, 'hasWarning' => false, 'diagnosticRan' => false,
        'hasRealms' => false, 'input' => $realmInput, 'realmUrl' => '/install/realms',
        'settingsUrl' => '/install/settings', 'authSchemaDetectionUrl' => '/install/realms/detect',
        'emulators' => ['azerothcore' => 'AzerothCore'], 'expansions' => [2 => 'Wrath']],
    'owner' => ['hasRealm' => true, 'ownerUrl' => '/install/owner', 'username' => '',
        'adminPinMinimumLength' => 8, 'adminPinMaximumLength' => 128],
    'settings' => ['settingsUrl' => '/install/settings', 'input' => ['title' => '', 'description' => '']],
    'upgrade' => ['hasJob' => false, 'upgradeStartUrl' => '/install/upgrade/start',
        'upgradeScriptUrl' => '/upgrade.js', 'databaseUrl' => '/install/database', 'upgradeMessage' => ''],
];

try {
    foreach (['en', 'de', 'fr', 'es', 'ro'] as $locale) {
        $GLOBALS['installerPhrases'] = require $root . '/app/Language/' . $locale . '/Installer.php';
        foreach ($pages as $page => $data) {
            $html = $renderer->render($root . '/app/Views', 'install/' . $page . '.tpl',
                array_replace($common, ['locale' => $locale], $data));
            $document = new DOMDocument();
            @$document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
            $xpath = new DOMXPath($document);
            $fields = $xpath->query('//input[not(@type="hidden") and not(@type="checkbox")'
                . ' and not(@inputmode="numeric") and not(@type="number")] | //textarea');
            if ($fields->length === 0) {
                throw new RuntimeException('Installer page rendered no editable fields: ' . $page);
            }
            foreach ($fields as $field) {
                $placeholder = $field->getAttribute('placeholder');
                if ($placeholder === '' || str_contains($placeholder, 'Installer.')
                    || !in_array($placeholder, $GLOBALS['installerPhrases'], true)) {
                    throw new RuntimeException('Missing translated placeholder: ' . $locale . '/' . $page);
                }
                if ($field->getAttribute('value') !== ''
                    || ($field->tagName === 'textarea' && $field->textContent !== '')) {
                    throw new RuntimeException('Placeholder examples must not become submitted defaults.');
                }
                $id = $field->getAttribute('id');
                if ($id === '' || $xpath->query('//label[@for="' . $id . '"]')->length !== 1) {
                    throw new RuntimeException('Placeholders must retain their accessible labels.');
                }
                if ($field->getAttribute('type') === 'password'
                    && in_array($field->getAttribute('name'), ['admin_pin', 'admin_pin_confirm'], true)
                    && ($field->hasAttribute('pattern') || $field->hasAttribute('inputmode')
                        || $field->getAttribute('minlength') !== '8'
                        || $field->getAttribute('maxlength') !== '128')) {
                    throw new RuntimeException('Owner ACP password must accept free-form input.');
                }
            }
            foreach ($xpath->query('//form[@method="post"]') as $form) {
                if ($xpath->query('.//input[@name="csrf_test" and @value="test-token"]', $form)->length !== 1) {
                    throw new RuntimeException('Installer forms must retain CSRF protection.');
                }
            }
        }
    }
} finally {
    foreach (glob($compile . '/*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo "Installer placeholders contract passed: 25 secure Smarty views, five languages, empty credential defaults, labels and CSRF.\n";
