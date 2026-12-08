<?php

declare(strict_types=1);

$toolbar = (string) file_get_contents(dirname(__DIR__) . '/app/Config/Toolbar.php');
$events = (string) file_get_contents(dirname(__DIR__) . '/app/Config/Events.php');

if (
    !str_contains($toolbar, 'public bool $hotReloadEnabled = false;')
    || !str_contains($events, '$toolbar->hotReloadEnabled')
    || !str_contains($events, "deleteCookie('debug-hot-reload')")
) {
    throw new RuntimeException('CI4 hot reload must stay opt-in to avoid upload-triggered reload loops.');
}

echo 'Debug toolbar hot-reload contract passed.' . PHP_EOL;
