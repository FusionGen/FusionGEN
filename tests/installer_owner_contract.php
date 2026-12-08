<?php

declare(strict_types=1);

$controller = (string) file_get_contents(
    __DIR__ . '/../app/Controllers/InstallerController.php',
);
$bootstrapper = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Installation/OwnerBootstrapper.php',
);
$migrations = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Installation/NativeMigrationInstaller.php',
);
$schema = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Installation/CmsSchemaInstaller.php',
);
$routes = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');
$template = (string) file_get_contents(
    __DIR__ . '/../app/Views/install/owner.tpl',
);

foreach (
    [
        'saveOwner()',
        "'username' => 'required|alpha_numeric|min_length[4]|max_length[32]'",
        'findAccountId(',
        'ensureCmsProfile(',
        'ownerConfigurationWriter()->write',
    ] as $expected
) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException(
            'Owner installer must use native CI4 validation and a verified existing account: ' .
                $expected,
        );
    }
}
if (
    str_contains($controller, "getPost('password')") ||
    str_contains($template, 'name="password"')
) {
    throw new RuntimeException(
        'Owner selection must never collect an authentication password.',
    );
}
foreach (
    [
        'Database::connect(\'account\')',
        'EmulatorRegistry::for($realm->emulator)',
        '->table($definition->table(\'account\'))',
        '->table(\'account_data\')',
    ] as $expected
) {
    $source = str_starts_with($expected, 'Database')
        ? (string) file_get_contents(__DIR__ . '/../app/Config/Services.php')
        : $bootstrapper;
    if (!str_contains($source, $expected)) {
        throw new RuntimeException(
            'Owner bootstrap must keep CMS and authentication data separate: ' .
                $expected,
        );
    }
}
if (
    !str_contains($migrations, 'migrations->latest()') ||
    !str_contains($schema, 'nativeMigrations->apply()')
) {
    throw new RuntimeException(
        'Native CI4 migrations must follow base CMS schema initialization.',
    );
}
foreach (
    [
        "get('install/owner'",
        "post('install/owner'",
        '{$csrfName}',
        '{$csrfHash}',
        'name="username"',
    ] as $expected
) {
    $source =
        str_starts_with($expected, "get('") ||
        str_starts_with($expected, "post('")
            ? $routes
            : $template;
    if (!str_contains($source, $expected)) {
        throw new RuntimeException(
            'Owner installer route or CSRF form is incomplete: ' . $expected,
        );
    }
}

echo "Installer owner contract passed.\n";
