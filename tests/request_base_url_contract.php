<?php

declare(strict_types=1);

use FusionGen\Http\RequestBaseUrlDetector;

require __DIR__ . '/../app/FusionGen/Http/RequestBaseUrlDetector.php';

$detector = new RequestBaseUrlDetector();
$configured = $detector->fromConfigured('HTTPS://Example.TEST:8443/community/public');
if ($configured !== [
    'baseURL' => 'https://example.test:8443/community/public/',
    'hostname' => 'example.test',
]) {
    throw new RuntimeException('Configured base URLs must be validated and normalized.');
}

$detected = $detector->detect([
    'HTTP_HOST' => 'example.test:8443',
    'HTTPS' => 'on',
    'SCRIPT_NAME' => '/community/public/index.php',
]);
if ($detected !== [
    'baseURL' => 'https://example.test:8443/community/public/',
    'hostname' => 'example.test',
]) {
    throw new RuntimeException('Web requests must derive their absolute base URL from the validated request authority.');
}

$trusted = $detector->detectTrusted([
    'HTTP_HOST' => 'attacker.example',
    'SERVER_NAME' => 'example.test',
    'SERVER_PORT' => '443',
    'HTTPS' => 'on',
    'SCRIPT_NAME' => '/index.php',
]);
if ($trusted !== [
    'baseURL' => 'https://example.test/',
    'hostname' => 'example.test',
]) {
    throw new RuntimeException('Installed fallback detection must ignore an untrusted Host header.');
}

foreach ([
    'ftp://example.test/',
    'https://user:pass@example.test/',
    'https://example.test/?query=1',
    'https://example.test/#fragment',
    'https://example.test/%2e%2e/private',
    'https://example.test/path%2fescape',
] as $baseUrl) {
    if ($detector->fromConfigured($baseUrl) !== null) {
        throw new RuntimeException('Unsafe configured base URL was accepted: ' . $baseUrl);
    }
}

foreach ([
    ['HTTP_HOST' => 'example.test/evil', 'SCRIPT_NAME' => '/index.php'],
    ['HTTP_HOST' => "example.test\r\nInjected: yes", 'SCRIPT_NAME' => '/index.php'],
    ['HTTP_HOST' => 'user@example.test', 'SCRIPT_NAME' => '/index.php'],
] as $server) {
    if ($detector->detect($server) !== null) {
        throw new RuntimeException('Unsafe request authority was accepted for base URL detection.');
    }
}

$appConfiguration = (string) file_get_contents(__DIR__ . '/../app/Config/App.php');
foreach ([
    "public string \$baseURL = 'http://localhost/';",
    '$this->localBaseUrl()',
    "WRITEPATH . 'install' . DIRECTORY_SEPARATOR . 'installed.lock'",
    '$detector->fromConfigured($localBaseUrl)',
    '$detector->detectTrusted($_SERVER)',
    "\$this->baseURL = \$detected['baseURL'];",
] as $required) {
    if (!str_contains($appConfiguration, $required)) {
        throw new RuntimeException('Application base URL configuration lost its CLI or request-time behavior.');
    }
}

echo "Request base URL contract passed.\n";
