<?php

declare(strict_types=1);

use CodeIgniter\Encryption\Encryption;
use FusionGen\Realms\RealmCredentialCipher;

require __DIR__ . '/../vendor/autoload.php';

if (!defined('APPPATH')) {
    define('APPPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);
}
require_once APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'Encryption.php';

$configuration = (new ReflectionClass(Config\Encryption::class))->newInstanceWithoutConstructor();
$configuration->key = random_bytes(32);
$configuration->previousKeys = [];
$cipher = new RealmCredentialCipher((new Encryption($configuration))->initialize($configuration));
$encrypted = $cipher->encrypt('realm-secret', 7, 'password');

if ($encrypted === 'realm-secret' || !$cipher->isEncrypted($encrypted)) {
    throw new RuntimeException('Realm credentials must be stored as versioned ciphertext.');
}
if ($cipher->decrypt($encrypted, 7, 'password') !== 'realm-secret') {
    throw new RuntimeException('A realm credential did not survive its encryption roundtrip.');
}

try {
    $cipher->decrypt($encrypted, 8, 'password');
    throw new RuntimeException('Realm-bound ciphertext was accepted by another realm.');
} catch (RuntimeException $exception) {
    if ($exception->getMessage() === 'Realm-bound ciphertext was accepted by another realm.') {
        throw $exception;
    }
}

try {
    $cipher->decrypt($encrypted, 7, 'console_password');
    throw new RuntimeException('Field-bound ciphertext was accepted by another credential field.');
} catch (RuntimeException $exception) {
    if ($exception->getMessage() === 'Field-bound ciphertext was accepted by another credential field.') {
        throw $exception;
    }
}

try {
    $cipher->decrypt('plaintext', 7, 'password');
    throw new RuntimeException('A plaintext realm credential was accepted at runtime.');
} catch (RuntimeException $exception) {
    if ($exception->getMessage() === 'A plaintext realm credential was accepted at runtime.') {
        throw $exception;
    }
}

echo 'Realm credential encryption contract passed.' . PHP_EOL;

foreach (['username', 'override_username_char', 'override_username_world', 'console_username'] as $field) {
    $username = str_repeat('u', 128);
    $value = $cipher->encrypt($username, 7, $field);
    if (!$cipher->isEncrypted($value) || $cipher->decrypt($value, 7, $field) !== $username) {
        throw new RuntimeException('Username encryption roundtrip failed.');
    }
    if (strlen($value) <= 255 || str_contains($value, $username)) {
        throw new RuntimeException('Username ciphertext fixture must exercise the expanded storage size.');
    }
    foreach ([[8, $field], [7, 'password']] as [$otherRealm, $otherField]) {
        try {
            $cipher->decrypt($value, $otherRealm, $otherField);
            throw new LogicException('Username ciphertext accepted in the wrong context.');
        } catch (RuntimeException) {
        }
    }
    try {
        $cipher->decrypt('plaintext-username', 7, $field);
        throw new LogicException('Plaintext username accepted at runtime.');
    } catch (RuntimeException) {
    }
}
$username = $cipher->encrypt('base-user', 7, 'username');
$override = $cipher->encrypt('characters-user', 7, 'override_username_char');
if ($cipher->decryptField(['username' => $username], 7, 'override_username_char', 'username') !== 'base-user'
    || $cipher->decryptField(['username' => $username, 'override_username_char' => $override], 7, 'override_username_char', 'username') !== 'characters-user'
    || $cipher->decryptField(['console_username' => null], 7, 'console_username') !== '') {
    throw new RuntimeException('Encrypted username fallback or empty value handling failed.');
}
try {
    $cipher->decryptField(['override_username_char' => $username], 7, 'override_username_char', 'username');
    throw new LogicException('Wrong-context username was accepted as an override.');
} catch (RuntimeException) {
}
echo 'Realm username encryption contract passed: long values, context binding, fallback and plaintext rejection.' . PHP_EOL;

foreach (['Realms/RealmCharacterDatabase.php', 'Realms/RealmWorldDatabase.php',
    'Realms/RealmConsoleClient.php', 'Installation/DatabaseConnectionTester.php'] as $file) {
    $source = (string) file_get_contents(APPPATH . 'FusionGen/' . $file);
    if (!str_contains($source, 'get_debug_type($exception)')
        || str_contains($source, "'message' => \$exception->getMessage()")) {
        throw new RuntimeException('Credential connection failures must not log raw driver messages.');
    }
}
