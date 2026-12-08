<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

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
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-visitors-smarty-' . bin2hex(random_bytes(8));
$views = __DIR__ . '/../modules/sidebox_visitors/Views';
$renderer = new SmartyRenderer($compile);
$data = [
    'summary' => '2 visitors online',
    'guestSummary' => '1 guest online',
    'members' => [['accountId' => 1, 'nickname' => '<unsafe-member>', 'url' => '/profile/1']],
    'hasMembers' => true,
    'hasGuests' => true,
    'hasVisitors' => true,
    'showDetails' => true,
    'text' => ['who' => 'Who?', 'hide' => 'Hide', 'nobody' => 'Nobody'],
];

try {
    $fragment = $renderer->render($views, 'fragment.tpl', $data);
    if (!str_contains($fragment, '&lt;unsafe-member&gt;')) {
        throw new RuntimeException('Visitor member names must remain Smarty-escaped.');
    }
    $renderer->render($views, 'sidebox.tpl', $data + [
        'statusUrl' => '/sidebox_visitors/status',
        'refreshInterval' => 60,
    ]);

    echo 'Visitor sidebox Smarty contract passed.' . PHP_EOL;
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
