<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;

if (!function_exists('lang')) {
    function lang(string $key, array $arguments = []): string
    {
        return $arguments === [] ? $key : vsprintf($key, $arguments);
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_donation_goal';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$configurationFields = require $module . '/Config/Configuration.php';

if (($manifest['permissions']['view']['default'] ?? null) !== true) {
    throw new RuntimeException('Donation goal sidebox must retain its public view permission.');
}

$configuration = require $module . '/Config/DonationGoal.php';
if ($configuration !== ['currency_sign' => '$', 'goal' => 100]) {
    throw new RuntimeException('Donation goal defaults must remain operator-owned Config values.');
}
foreach (['currency_sign', 'goal'] as $key) {
    if (($configurationFields[$key]['file'] ?? null) !== 'Config/DonationGoal.php') {
        throw new RuntimeException('Donation goal configuration metadata is incomplete.');
    }
}
if (isset($manifest['configuration'])) {
    throw new RuntimeException('Donation goal manifest must not contain module configuration.');
}

$reader = (string) file_get_contents($module . '/Infrastructure/MonthlyDonationReader.php');
foreach (['monthly_income', "->where('month', \$month)", 'sidebox_donation_goal_', 'save($key, $amount, 30)'] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Donation reader lost its bounded native CMS query: ' . $expected);
    }
}

$sidebox = (string) file_get_contents($module . '/Sidebox.php');
$controller = (string) file_get_contents($module . '/Controllers/SideboxDonationGoalController.php');
$shell = (string) file_get_contents($module . '/Views/sidebox.tpl');
$script = (string) file_get_contents($module . '/Assets/js/sidebox.js');
foreach (["site_url('sidebox_donation_goal/content')", "'fragment.tpl'"] as $expected) {
    if (!str_contains($sidebox, $expected)) {
        throw new RuntimeException('Donation goal sidebox endpoint is incomplete: ' . $expected);
    }
}
foreach (['implements AutoRouteController', 'validateData(', 'canViewPlacement(', 'no-store'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Donation goal controller is incomplete: ' . $expected);
    }
}
foreach (['data-sidebox-donation-goal', 'data-content-url'] as $expected) {
    if (!str_contains($shell, $expected)) {
        throw new RuntimeException('Donation goal shell is incomplete: ' . $expected);
    }
}
foreach (['fetch(', 'DOMParser', 'replaceChildren'] as $expected) {
    if (!str_contains($script, $expected)) {
        throw new RuntimeException('Donation goal loader is incomplete: ' . $expected);
    }
}
foreach (['MX_Controller', 'get_instance()', 'application/modules'] as $forbidden) {
    if (str_contains($reader, $forbidden)) {
        throw new RuntimeException('Donation goal reader must not retain CI3 runtime usage.');
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-donation-goal-' . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render($module . '/Views', 'fragment.tpl', [
        'monthKey' => 'month8',
        'year' => '2026',
        'currencySign' => '$',
        'current' => 25,
        'goal' => 100,
        'percentage' => 25,
    ]);
    if (!str_contains($output, 'month8') || !str_contains($output, 'value="25"')) {
        throw new RuntimeException('Donation goal Smarty view did not render its native data.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

foreach ([
    '/application/modules/sidebox_donation_goal/config/donation_goal.php',
    '/application/modules/sidebox_donation_goal/controllers/Donation_goal.php',
    '/application/modules/sidebox_donation_goal/views/goal.tpl',
    '/application/modules/sidebox_donation_goal/manifest.json',
] as $legacy) {
    if (file_exists($root . $legacy)) {
        throw new RuntimeException('Legacy donation goal file remains: ' . $legacy);
    }
}

echo "Donation goal sidebox contract passed.\n";
