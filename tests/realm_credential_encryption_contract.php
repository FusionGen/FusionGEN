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
