<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$guard = (string) file_get_contents(
    $root . '/app/FusionGen/Realms/RealmDatabaseEndpointGuard.php',
);
$character = (string) file_get_contents(
    $root . '/app/FusionGen/Realms/RealmCharacterDatabase.php',
);
$world = (string) file_get_contents(
    $root . '/app/FusionGen/Realms/RealmWorldDatabase.php',
);
$registry = (string) file_get_contents(
    $root . '/app/FusionGen/Realms/RealmRegistry.php',
);
$status = (string) file_get_contents(
    $root . '/app/FusionGen/Realms/RealmStatusReader.php',
);
$services = (string) file_get_contents($root . '/app/Config/Services.php');

foreach (['CONNECT_TIMEOUT_SECONDS = 3.0', 'stream_socket_client(', 'FILTER_VALIDATE_IP'] as $expected) {
    if (!str_contains($guard, $expected)) {
        throw new RuntimeException('Realm database endpoint guard is incomplete: ' . $expected);
    }
}

foreach (['private ?array $realms = null;', '$this->realms !== null', 'foreach ($this->all() as $realm)', 'EmulatorRegistry::for($emulator)'] as $expected) {
    if (!str_contains($registry, $expected)) {
        throw new RuntimeException('Realm registry request cache is incomplete: ' . $expected);
    }
}
if (!str_contains($registry, "table('realms')") || !str_contains($registry, "select('*')")) {
    throw new RuntimeException('The general realm registry query must retain complete realm records.');
}

foreach ([$character, $world] as $source) {
    foreach ([
        'private const FAILURE_CACHE_TTL = 10;',
        'private array $connections = [];',
        'private array $failures = [];',
        'isset($this->connections[$identity])',
        'recentlyFailed(',
        'rememberFailure(',
        'assertReachable(',
    ] as $expected) {
        if (!str_contains($source, $expected)) {
            throw new RuntimeException('Realm database connection reuse is incomplete: ' . $expected);
        }
    }
}
if (substr_count($services, 'static::cache(),') < 3) {
    throw new RuntimeException('Realm database failure throttling is not wired to the operational cache.');
}

foreach (['CONNECT_TIMEOUT_SECONDS = 3.0', 'FILTER_FLAG_IPV6', "'[' . \$hostname . ']'"] as $expected) {
    if (!str_contains($status, $expected)) {
        throw new RuntimeException('Realm status endpoint handling is incomplete: ' . $expected);
    }
}

echo 'Realm database connection contract passed.' . PHP_EOL;
