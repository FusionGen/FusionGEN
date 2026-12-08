<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$reader = (string) file_get_contents(
    $root . '/app/FusionGen/Themes/ThemeAccountSummaryReader.php',
);
$services = (string) file_get_contents($root . '/app/Config/Services.php');

foreach ([
    'AssetUrlGenerator',
    'ModuleManager',
    "['profile', 'ucp']",
    'syncEnabled($module)',
    "module(\$module, 'images/avatar/' . \$name)",
    'private ?array $summary = null',
    '/^(?:rookie_avatar_[1-9][0-9]*|staff_[1-9][0-9]*)\\.(?:gif|jpe?g|png)$/',
] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Theme account avatar resolution is incomplete: ' . $expected);
    }
}
if (str_contains($reader, 'uploads/avatars')) {
    throw new RuntimeException('Theme account avatars must not use the removed CI3 upload path.');
}
if (
    !str_contains($services, 'static::assetUrlGenerator()')
    || !str_contains($services, 'function themeAccountSummaryReader(')
    || !str_contains($services, 'static::themeAccountSummaryReader()')
) {
    throw new RuntimeException('Theme account avatars are not connected to the native asset registry.');
}
foreach (['rookie_avatar_1.jpg', 'staff_15.gif', 'staff_16.png', 'staff_21.gif'] as $avatar) {
    if (!is_file($root . '/modules/profile/Assets/images/avatar/' . $avatar)) {
        throw new RuntimeException('A shipped account avatar is missing: ' . $avatar);
    }
}
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
preg_match_all(
    "/\(\d+, '((?:rookie_avatar_[1-9][0-9]*|staff_[1-9][0-9]*)\.(?:gif|jpe?g|png))', [01]\)/",
    $schema,
    $matches,
);
$databaseAvatars = array_values(array_unique($matches[1] ?? []));
$accountAvatarFiles = static function (string $directory): array {
    return array_values(array_filter(
        scandir($directory) ?: [],
        static fn (string $name): bool => preg_match(
            '/\.(?:gif|jpe?g|png)$/i',
            $name,
        ) === 1,
    ));
};
$profileAvatars = $accountAvatarFiles(
    $root . '/modules/profile/Assets/images/avatar',
);
$ucpAvatars = $accountAvatarFiles(
    $root . '/modules/ucp/Assets/images/avatar',
);
sort($databaseAvatars);
sort($profileAvatars);
sort($ucpAvatars);
if ($databaseAvatars !== $profileAvatars || $databaseAvatars !== $ucpAvatars) {
    throw new RuntimeException('Database, Profile and UCP avatar sets are not identical.');
}

echo 'Theme account avatar contract passed.' . PHP_EOL;
