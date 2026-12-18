<?php

declare(strict_types=1);

require __DIR__ . '/../app/FusionGen/Themes/ThemeAccountMenu.php';

use FusionGen\Themes\ThemeAccountMenu;

$items = [
    ['module' => 'player_tools', 'label' => 'Example.tools'],
    ['module' => 'moderation', 'permission' => 'view', 'label' => 'Example.moderation'],
    ['module' => 'admin', 'permission' => 'view_dashboard', 'label' => 'Example.admin'],
];
$url = static fn (string $path): string => '/site/' . $path;
$player = ThemeAccountMenu::links(['account_menu_links' => $items],
    static fn (string $module, string $permission): bool => $module === 'player_tools', $url);
if (array_column($player, 'module') !== ['player_tools'] || $player[0]['url'] !== '/site/player_tools') {
    throw new RuntimeException('Account navigation must use module access and subdirectory-safe URLs.');
}
$staff = ThemeAccountMenu::links(['account_menu_links' => $items],
    static fn (string $module, string $permission): bool => $module !== 'admin' || $permission === 'view_dashboard', $url);
if (array_column($staff, 'module') !== ['player_tools', 'moderation', 'admin']) {
    throw new RuntimeException('Explicit staff permissions must control staff account links in configured order.');
}
foreach ([
    ['module' => 'admin', 'path' => 'https://other.invalid', 'label' => 'Example.admin'],
    ['module' => 'admin', 'path' => '../admin', 'label' => 'Example.admin'],
    ['module' => 'admin', 'permission' => '*', 'label' => 'Example.admin'],
    ['module' => 'admin', 'label' => '<script>'],
    ['module' => '../admin', 'label' => 'Example.admin'],
] as $invalid) {
    if (ThemeAccountMenu::links(['account_menu_links' => [$invalid]], static fn (): bool => true, $url) !== []) {
        throw new RuntimeException('Malformed account links must be rejected.');
    }
}
if (ThemeAccountMenu::links([], static fn (): bool => true, $url) !== []
    || ThemeAccountMenu::links(['account_menu_links' => array_fill(0, 25, $items[0])], static fn (): bool => true, $url) !== []) {
    throw new RuntimeException('Missing or oversized account menus must fail closed.');
}

echo "Theme account menu passed: module/ACL filtering, staff permissions, internal URLs, order and invalid config.\n";
