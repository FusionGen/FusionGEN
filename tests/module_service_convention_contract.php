<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$registry = (string) file_get_contents($root . '/app/FusionGen/Modules/ModuleServiceRegistry.php');
$common = (string) file_get_contents($root . '/app/Common.php');
$services = (string) file_get_contents($root . '/app/Config/Services.php');
$tooltip = (string) file_get_contents($root . '/modules/tooltip/Config/Services.php');
$controller = (string) file_get_contents($root . '/modules/tooltip/Controllers/TooltipController.php');

foreach (['Config', 'Services', 'assertEnabled', 'registerEnabled', 'must return an object'] as $expected) {
    if (!str_contains($registry, $expected)) {
        throw new RuntimeException('Module service convention is incomplete: ' . $expected);
    }
}
if (!str_contains($common, 'function module_service') || !str_contains($services, 'function moduleServiceRegistry')) {
    throw new RuntimeException('Module service convention must be globally reachable without central module factories.');
}
if (!str_contains($tooltip, 'class Services') || !str_contains($controller, "module_service('tooltip', 'presenter')")) {
    throw new RuntimeException('Tooltip must demonstrate module-local service registration.');
}

echo "Module service convention contract passed.\n";
