<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;

if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return $key;
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Sideboxes/RenderedSidebox.php';
require __DIR__ . '/../app/FusionGen/Rendering/RenderedPage.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$services = (string) file_get_contents(__DIR__ . '/../app/Config/Services.php');
if (
    !str_contains($services, 'static::fusionGenConfiguration()->smartyCompilePath')
    || !str_contains($services, 'return $config instanceof FusionGen ? $config : new FusionGen();')
) {
    throw new RuntimeException('Installer Smarty rendering must retain a database-free compile-path fallback.');
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-installer-smarty-' . bin2hex(random_bytes(8));
defined('WRITEPATH') || define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);

try {
    $input = [
        'realm_name' => '',
        'hostname' => 'realm.example.test',
        'char_hostname' => 'characters.example.test',
        'char_username' => 'characters',
        'char_password' => '',
        'char_port' => '3306',
        'char_database' => 'characters',
        'world_hostname' => 'world.example.test',
        'world_username' => 'world',
        'world_password' => '',
        'world_port' => '3307',
        'world_database' => 'world',
        'cap' => '100',
        'expansion' => '2',
        'console_username' => '',
        'console_password' => '',
        'console_port' => '',
        'emulator' => 'trinitycore',
        'realm_port' => '8085',
    ];
    $output = (new SmartyRenderer($compile))->render(__DIR__ . '/../app/Views', 'install/realms.tpl', [
        'locale' => 'en',
        'pageTitle' => 'Install',
        'bootstrapCssUrl' => '/bootstrap.css',
        'installerCssUrl' => '/installer.css',
        'languageUrl' => '/install',
        'languages' => [['code' => 'en', 'label' => 'English', 'selected' => true]],
        'stepCounter' => 'Step 4 of 7',
        'currentStep' => 4,
        'stepCount' => 7,
        'steps' => array_map(static fn (int $step): array => ['number' => $step, 'label' => (string) $step], range(1, 7)),
        'bootstrapJsUrl' => '/bootstrap.js',
        'installerJsUrl' => '/installer.js',
        'available' => true,
        'realms' => [],
        'hasRealms' => false,
        'errors' => [],
        'hasErrors' => false,
        'warning' => '',
        'hasWarning' => false,
        'input' => $input,
        'realmUrl' => '/install/realms',
        'settingsUrl' => '/install/settings',
        'emulators' => ['trinitycore' => 'TrinityCore'],
        'expansions' => [2 => 'Wrath of the Lich King'],
        'csrfName' => 'csrf_test_name',
        'csrfHash' => 'token',
    ]);

    foreach ([
        '<!doctype html>',
        'data-installer-shell',
        'href="/bootstrap.css"',
        'href="/installer.css"',
        'name="char_hostname"',
        'characters.example.test',
        'name="world_hostname"',
        'world.example.test',
    ] as $expected) {
        if (!str_contains($output, $expected)) {
            throw new RuntimeException('Installer Smarty output lacks a separate realm database field: ' . $expected);
        }
    }
    foreach (['start', 'copy', 'ready', 'failed'] as $phase) {
        $data = [
            'locale'=>'en','pageTitle'=>'Upgrade','bootstrapCssUrl'=>'/bootstrap.css','installerCssUrl'=>'/installer.css',
            'languageUrl'=>'/install/upgrade','languages'=>[],'stepCounter'=>'2/7','currentStep'=>2,'stepCount'=>7,'steps'=>[],
            'bootstrapJsUrl'=>'/bootstrap.js','installerJsUrl'=>'/installer.js','errors'=>[],'hasErrors'=>false,
            'hasJob'=>$phase!=='start','report'=>['phase'=>$phase,'phaseLabel'=>$phase,'index'=>0,'total'=>1,'table'=>'fixture'],
            'upgradeStartUrl'=>'/install/upgrade/start','upgradeStepUrl'=>'/install/upgrade/step',
            'upgradeActivateUrl'=>'/install/upgrade/activate','upgradeScriptUrl'=>'/assets/installer/upgrade.js',
            'databaseUrl'=>'/install/database','upgradeMessage'=>'','csrfName'=>'csrf_test_name','csrfHash'=>'test-token',
        ];
        $html = (new SmartyRenderer($compile))->render(__DIR__ . '/../app/Views', 'install/upgrade.tpl', $data);
        $document = new DOMDocument(); @$document->loadHTML($html); $xpath = new DOMXPath($document);
        foreach ($xpath->query('//form[@method="post"]') as $form) {
            if ($xpath->query('.//input[@type="hidden" and @name="csrf_test_name" and @value="test-token"]', $form)->length !== 1) {
                throw new RuntimeException('Each upgrade POST form must include exactly one CSRF token: '.$phase);
            }
        }
    }
    foreach ([false, true] as $isUpgrade) {
        $data['isV2Upgrade'] = $isUpgrade;
        $data['settingsUrl'] = '/install/settings';
        $data['input'] = ['title' => 'Fixture', 'description' => '', 'max_expansion' => $isUpgrade ? '' : '4'];
        $data['accountExpansions'] = [
            ['value' => '0', 'name' => 'Classic', 'selected' => false],
            ['value' => '4', 'name' => 'Mists of Pandaria', 'selected' => !$isUpgrade],
        ];
        $html = (new SmartyRenderer($compile))->render(__DIR__ . '/../app/Views', 'install/settings.tpl', $data);
        $document = new DOMDocument(); @$document->loadHTML($html); $xpath = new DOMXPath($document);
        if ($xpath->query('//form[@method="post"]//select[@name="max_expansion" and @required]/option[@value="4"]')->length !== 1
            || $xpath->query('//select[@name="max_expansion"]/option[@value="4" and @selected]')->length !== (int) !$isUpgrade
            || $xpath->query('//input[@type="file" and not(@name) and not(ancestor::form)]')->length !== (int) $isUpgrade) {
            throw new RuntimeException('Installer account expansion field or local-only upgrade picker is incorrect.');
        }
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo 'Installer Smarty contract passed.' . PHP_EOL;
