<?php

declare(strict_types=1);

use FusionGen\Installation\ConnectionConfigurationWriter;
use FusionGen\Configuration\EncryptedConnectionConfiguration;

require __DIR__ . '/../app/FusionGen/Configuration/PhpArrayExporter.php';
require __DIR__ . '/../app/FusionGen/Configuration/EncryptedConnectionConfiguration.php';
require __DIR__ . '/../app/FusionGen/Installation/ConnectionConfigurationWriter.php';

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-db-config-' . bin2hex(random_bytes(8));
$path = $directory . DIRECTORY_SEPARATOR . 'connections.php';
mkdir($directory, 0775, true);

try {
    $writer = new ConnectionConfigurationWriter($path);
    $writer->write(
        ['hostname' => 'cms.example.test', 'username' => 'cms_user', 'password' => 'cms_secret', 'database' => 'fusiongen', 'port' => 3307],
        ['hostname' => 'auth.example.test', 'username' => 'auth_user', 'password' => 'auth_secret', 'database' => 'auth', 'port' => 3308],
    );
    $connections = EncryptedConnectionConfiguration::read($path);
    if (str_contains((string) file_get_contents($path), 'array (')) {
        throw new RuntimeException('Generated connection configuration must use short array syntax.');
    }
    if (($connections['default']['hostname'] ?? null) !== 'cms.example.test' || ($connections['account']['port'] ?? null) !== 3308) {
        throw new RuntimeException('The local configuration must retain distinct CMS and authentication connections.');
    }
    $encryptionKey = (string) ($connections['encryption']['key'] ?? '');
    if (!str_starts_with($encryptionKey, 'base64:') || strlen((string) base64_decode(substr($encryptionKey, 7), true)) !== 32) {
        throw new RuntimeException('The installer must generate one private 256-bit realm encryption key.');
    }
    $writer->ensureEncryptionKey();
    $unchanged = EncryptedConnectionConfiguration::read($path);
    if (($unchanged['encryption']['key'] ?? null) !== $encryptionKey) {
        throw new RuntimeException('An existing realm encryption key must never be rotated implicitly.');
    }

    $writer->write(
        ['hostname' => 'cms-retry.example.test', 'username' => 'cms_retry', 'password' => 'new_secret', 'database' => 'fusiongen_retry', 'port' => 3309],
        ['hostname' => 'auth-retry.example.test', 'username' => 'auth_retry', 'password' => 'new_secret', 'database' => 'auth_retry', 'port' => 3310],
    );
    $replaced = EncryptedConnectionConfiguration::read($path);
    if (
        ($replaced['default']['hostname'] ?? null) !== 'cms-retry.example.test'
        || ($replaced['account']['port'] ?? null) !== 3310
        || ($replaced['encryption']['key'] ?? null) !== $encryptionKey
    ) {
        throw new RuntimeException('A repeated installer attempt must replace connections while preserving its encryption key.');
    }

    file_put_contents($path, "<?php\nthis is not valid php", LOCK_EX);
    $writer->write(
        ['hostname' => 'cms-recovered.example.test', 'username' => 'cms', 'password' => '', 'database' => 'cms', 'port' => 3306],
        ['hostname' => 'auth-recovered.example.test', 'username' => 'auth', 'password' => '', 'database' => 'auth', 'port' => 3306],
    );
    $recovered = EncryptedConnectionConfiguration::read($path);
    if (($recovered['default']['hostname'] ?? null) !== 'cms-recovered.example.test') {
        throw new RuntimeException('A malformed partial installer configuration must be replaceable on retry.');
    }

    echo "Database local configuration writer contract passed.\n";
} finally {
    if (is_file($path)) {
        unlink($path);
    }
    if (is_dir($directory)) {
        foreach (glob($directory . '/connections.key.php*') ?: [] as $keyFile) {
            unlink($keyFile);
        }
        rmdir($directory);
    }
}
