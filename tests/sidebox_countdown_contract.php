<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_countdown';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$configuration = require $module . '/Config/Countdown.php';
$fields = require $module . '/Config/Configuration.php';
$provider = (string) file_get_contents($module . '/Sidebox.php');
$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
$javascript = (string) file_get_contents($module . '/Assets/js/sidebox.js');
$css = (string) file_get_contents($module . '/Assets/css/sidebox.css');

if (
    ($manifest['permissions']['view']['default'] ?? null) !== true
    || isset($manifest['roles'])
) {
    throw new RuntimeException('Countdown sidebox must declare its public view permission without roles.');
}
if (isset($manifest['configuration']) || is_file($module . '/Config/Routes.php')) {
    throw new RuntimeException('Countdown configuration belongs in Config files and the provider needs no route file.');
}
if (
    $configuration !== [
        'target_timestamp' => 0,
        'show_seconds' => true,
        'message' => ['en' => '', 'fr' => '', 'es' => '', 'ro' => '', 'de' => ''],
        'completed_message' => ['en' => '', 'fr' => '', 'es' => '', 'ro' => '', 'de' => ''],
    ]
) {
    throw new RuntimeException('Countdown defaults must remain operator-owned multilingual Config values.');
}
foreach (['target_timestamp', 'show_seconds'] as $field) {
    if (($fields[$field]['file'] ?? null) !== 'Config/Countdown.php') {
        throw new RuntimeException('Countdown configuration metadata is incomplete: ' . $field);
    }
}
foreach ([
    'implements SideboxProvider',
    "service('request')->getLocale()",
    "service('smartyRenderer')",
    'microtime(true)',
    'MAX_TARGET_TIMESTAMP',
    'MAX_MESSAGE_LENGTH',
] as $expected) {
    if (!str_contains($provider, $expected)) {
        throw new RuntimeException('Countdown provider is missing its native contract: ' . $expected);
    }
}
foreach (['<script', 'javascript:', 'nofilter'] as $forbidden) {
    if (str_contains($template, $forbidden)) {
        throw new RuntimeException('Countdown Smarty view contains unsafe inline behavior: ' . $forbidden);
    }
}
foreach ([
    "querySelectorAll('[data-sidebox-countdown]')",
    'performance.now()',
    'Number.isSafeInteger',
    'textContent',
    'container.isConnected',
    'window.setTimeout',
] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Countdown JavaScript is missing safe multi-instance timing: ' . $expected);
    }
}
foreach (['innerHTML', 'eval(', 'fetch('] as $forbidden) {
    if (str_contains($javascript, $forbidden)) {
        throw new RuntimeException('Countdown JavaScript contains unnecessary unsafe or remote behavior: ' . $forbidden);
    }
}
foreach (['font-variant-numeric', 'auto-fit', 'prefers-reduced-motion'] as $expected) {
    if (!str_contains($css, $expected)) {
        throw new RuntimeException('Countdown responsive styling is incomplete: ' . $expected);
    }
}

$languageKeys = [
    'manifestName',
    'manifestDescription',
    'permissionView',
    'targetTimestamp',
    'showSeconds',
    'defaultMessage',
    'defaultCompletedMessage',
    'notConfigured',
    'days',
    'hours',
    'minutes',
    'seconds',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/SideboxCountdown.php';
    foreach ($languageKeys as $key) {
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException('Countdown translation is missing: ' . $locale . '.' . $key);
        }
    }
}

$compile = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-countdown-'
    . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render(
        $module . '/Views',
        'sidebox.tpl',
        [
            'configured' => true,
            'completed' => false,
            'targetTimestamp' => 1_800_000_000,
            'serverTimestamp' => 1_700_000_000_000,
            'showSeconds' => true,
            'message' => 'Upcoming event',
            'completedMessage' => 'Started',
            'text' => [
                'notConfigured' => 'Not configured',
                'days' => 'Days',
                'hours' => 'Hours',
                'minutes' => 'Minutes',
                'seconds' => 'Seconds',
            ],
        ],
    );
    if (
        !str_contains($output, 'data-sidebox-countdown')
        || !str_contains($output, 'data-countdown-state="active"')
        || !str_contains($output, 'Upcoming event')
    ) {
        throw new RuntimeException('Countdown Smarty view did not render its safe data contract.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo 'Countdown sidebox contract passed.' . PHP_EOL;
