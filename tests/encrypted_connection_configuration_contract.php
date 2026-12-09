<?php

declare(strict_types=1);

use FusionGen\Configuration\EncryptedConnectionConfiguration as Store;
use FusionGen\Configuration\PhpArrayExporter;
use FusionGen\Installation\ConnectionConfigurationWriter;
use FusionGen\Updates\UpdatePathPolicy;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/FusionGen/Configuration/EncryptedConnectionConfiguration.php';
$directory = sys_get_temp_dir() . '/fg-private-config-' . bin2hex(random_bytes(6));
mkdir($directory, 0700);
mkdir($directory . '/other', 0700);
$path = $directory . '/connections.php';
$keyPath = Store::keyPath($path);
$cms = ['hostname' => 'cms.example.test', 'username' => 'fixture-cms-user', 'password' => 'fixture-cms-password', 'database' => 'fixture-cms', 'port' => 3306];
$auth = array_replace($cms, ['username' => 'fixture-auth-user', 'password' => 'fixture-auth-password']);
$check = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$reject = static function (callable $call): void {
    try { $call(); } catch (RuntimeException) { return; }
    throw new LogicException('Expected private configuration rejection.');
};
try {
    $writer = new ConnectionConfigurationWriter($path);
    $writer->write($cms, $auth);
    $config = Store::read($path);
    $realmKey = $config['encryption']['key'];
    $key = file_get_contents($keyPath);
    $raw = file_get_contents($path);
    foreach ([$cms['hostname'], $cms['username'], $cms['password'], $auth['username'], $auth['password'], $realmKey] as $private) {
        $check(!str_contains($raw, $private), 'Private values remain visible in connections.php.');
    }
    $check(Store::isProtected($path) && $config['default']['username'] === $cms['username']
        && $config['account']['password'] === $auth['password'], 'Encrypted config roundtrip failed.');
    $writer->protect();
    $writer->ensureEncryptionKey();
    $check(file_get_contents($path) === $raw && file_get_contents($keyPath) === $key, 'Repeated protection changed keys or ciphertext.');
    $writer->write($cms, $auth);
    $check(Store::read($path)['encryption']['key'] === $realmKey && file_get_contents($keyPath) === $key,
        'Installer retry rotated an existing key.');

    $second = $directory . '/other/connections.php';
    (new ConnectionConfigurationWriter($second))->write($cms, $auth);
    $check(file_get_contents(Store::keyPath($second)) !== $key, 'Independent installations share a connection key.');
    $valid = file_get_contents($path);
    copy(Store::keyPath($second), $keyPath);
    $reject(static fn () => Store::read($path));
    file_put_contents($keyPath, $key);
    rename($keyPath, $keyPath . '.saved');
    $reject(static fn () => Store::read($path));
    $reject(static fn () => $writer->write($cms, $auth));
    $check(!file_exists($keyPath) && file_get_contents($path) === $valid, 'Missing-key retry replaced protected data or created a new key.');
    rename($keyPath . '.saved', $keyPath);
    $envelope = require $path;
    $bytes = base64_decode($envelope['ciphertext'], true);
    $bytes[0] = chr(ord($bytes[0]) ^ 1);
    $envelope['ciphertext'] = base64_encode($bytes);
    file_put_contents($path, '<?php return ' . PhpArrayExporter::export($envelope) . ';');
    $reject(static fn () => Store::read($path));
    $reject(static fn () => $writer->write($cms, $auth));
    file_put_contents($path, $valid);

    // Conversion of a pre-existing cleartext installation retains its realm encryption key.
    file_put_contents($path, '<?php return ' . PhpArrayExporter::export($config) . ';');
    $check(!Store::isProtected($path) && Store::read($path) === $config, 'Legacy read compatibility failed.');
    $writer->protect();
    $check(Store::isProtected($path) && Store::read($path) === $config, 'Legacy conversion changed connection settings or the realm key.');

    $policy = new UpdatePathPolicy(dirname(__DIR__), ['app'], []);
    foreach (['app/Config/connections.php', 'app/Config/connections.key.php', 'app/Config/connections.key.php.lock'] as $private) {
        $check($policy->isProtected($private), 'Updater can replace a private connection file.');
        $reject(static fn () => $policy->destination($private));
    }
    $routes = file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
    $check(str_contains($routes, "post('admin/settings/connections/protect'")
        && str_contains($routes, 'totpstepup:admin/settings'), 'ACP encryption action lacks protected POST/TOTP routing.');
    echo "Encrypted connection configuration contract passed: private envelope, independent key, tamper/wrong/missing-key rejection, retries, legacy conversion and protected update paths.\n";
} finally {
    foreach ([$directory . '/other', $directory] as $folder) {
        foreach (glob($folder . '/*') ?: [] as $file) if (is_file($file) || is_link($file)) unlink($file);
        rmdir($folder);
    }
}
