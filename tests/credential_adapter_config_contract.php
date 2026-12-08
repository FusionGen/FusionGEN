<?php

declare(strict_types=1);

$services = (string) file_get_contents(__DIR__ . '/../app/Config/Services.php');
$config = (string) file_get_contents(
    __DIR__ . '/../app/Config/Authentication.php',
);
$environment = (string) file_get_contents(__DIR__ . '/../.env.example');
$database = (string) file_get_contents(__DIR__ . '/../app/Config/Database.php');
$localDatabaseTemplate = (string) file_get_contents(
    __DIR__ . '/../app/Config/connections.php.dist',
);
$realms = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Realms/RealmRegistry.php',
);

foreach (
    [
        'EmulatorRegistry::for($realm->emulator)',
        'realmRegistry()->authenticationRealm',
        'Database::connect(\'account\')',
        'new EmulatorAccountCredentials(',
        'new UnavailableCredentialVerifier()',
    ] as $expected
) {
    if (!str_contains($services, $expected)) {
        throw new RuntimeException(
            'Credential adapter selection is missing required fail-closed behaviour: ' .
                $expected,
        );
    }
}

foreach (
    ['database.default.', 'database.account.', 'FUSIONGEN_CREDENTIAL_ADAPTER'] as $forbidden
) {
    if (str_contains($environment, $forbidden)) {
        throw new RuntimeException(
            'CMS/auth credentials and adapter selection must not be configured through .env.example.',
        );
    }
}

if (!str_contains($config, 'public int $realmId = 0')) {
    throw new RuntimeException(
        'The authentication realm must be selected by native CI4 configuration.',
    );
}

if (!str_contains($database, 'public array $account')) {
    throw new RuntimeException(
        'The account database must be an explicit CI4 database connection.',
    );
}
if (
    !str_contains($database, 'connections.php') ||
    !str_contains($localDatabaseTemplate, "'default' =>") ||
    !str_contains($localDatabaseTemplate, "'account' =>")
) {
    throw new RuntimeException(
        'CMS and account credentials must use the ignored local CI4 database config.',
    );
}

foreach (
    [
        "->table('realms')",
        'function all()',
        'function authenticationRealm(int $realmId = 0)',
    ] as $expected
) {
    if (!str_contains($realms, $expected)) {
        throw new RuntimeException(
            'Realm selection must come from the existing CMS realms table: ' .
                $expected,
        );
    }
}

echo "Credential adapter configuration contract passed.\n";
