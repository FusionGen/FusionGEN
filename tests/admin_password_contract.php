<?php

declare(strict_types=1);

use CodeIgniter\Validation\StrictRules\Rules;
use Config\AdminSecurity;
use FusionGen\Administration\AdminPinHasher;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Config/AdminSecurity.php';

// Avoid bootstrapping application configuration or touching an installed database.
$configuration = (new ReflectionClass(AdminSecurity::class))->newInstanceWithoutConstructor();
$rules = new Rules();
$validate = static function (string $value, bool $creating) use ($configuration, $rules): bool {
    foreach (explode('|', $configuration->credentialRules($creating)) as $rule) {
        if (!preg_match('/^([a-z_]+)(?:\[([0-9]+)\])?$/D', $rule, $parts)) {
            throw new RuntimeException('Unexpected ACP credential rule.');
        }
        if (!(isset($parts[2]) ? $rules->{$parts[1]}($value, $parts[2]) : $rules->{$parts[1]}($value))) {
            return false;
        }
    }
    return true;
};

foreach ([
    ['Abc!23xy', true, true],
    [' A passphrase with spaces! ', true, true],
    ['Äpfel & Öl <"test">', true, true],
    [str_repeat('界', 128), true, true],
    [str_repeat('x', 129), true, false],
    ['short', true, false],
    ['        ', true, false],
    ['', false, false],
    ['123456', true, false],
    ['123456', false, true],
    ['123456789012', false, true],
    ['Abc!23xy', false, true],
] as [$value, $creating, $expected]) {
    if ($validate($value, $creating) !== $expected) {
        throw new RuntimeException('ACP password or legacy PIN validation failed.');
    }
}

$secret = random_bytes(32);
$hasher = new AdminPinHasher($secret);
// Reproduce the old hashing algorithm independently: stored hashes need no migration.
$legacyHash = password_hash(hash_hmac('sha256', '123456', $secret), PASSWORD_BCRYPT);
if (!$hasher->verify('123456', $legacyHash) || $hasher->verify('123457', $legacyHash)) {
    throw new RuntimeException('Existing numeric ACP PINs must remain valid.');
}
$password = '  Äpfel & Öl <"test"> ' . str_repeat('界', 90) . '!  ';
$hash = $hasher->hash($password);
if (!$hasher->verify($password, $hash)
    || $hasher->verify(trim($password), $hash)
    || $hasher->verify($password . 'x', $hash)
    || (new AdminPinHasher(random_bytes(32)))->verify($password, $hash)) {
    throw new RuntimeException('ACP passwords must preserve spaces, Unicode and their full suffix.');
}
// This also covers installations falling back to bcrypt instead of Argon2id.
$bcryptHash = password_hash(hash_hmac('sha256', $password, $secret), PASSWORD_BCRYPT);
if (!$hasher->verify($password, $bcryptHash) || $hasher->verify($password . 'x', $bcryptHash)) {
    throw new RuntimeException('ACP password suffixes must not be truncated at bcrypt’s byte limit.');
}

$root = dirname(__DIR__);
foreach ([
    'app/Controllers/InstallerController.php',
    'modules/admin/Controllers/AdminAccessController.php',
    'modules/admin/Controllers/AccountAdminController.php',
    'modules/ucp/Controllers/SecurityController.php',
] as $file) {
    $source = (string) file_get_contents($root . '/' . $file);
    if (!str_contains($source, '->credentialRules(')
        || preg_match('/trim\(\(string\) \$this->request->getPost\(\'(?:pin|pin_confirm|admin_pin|admin_pin_confirm|current_pin|new_pin|new_pin_confirm)\'/s', $source)) {
        throw new RuntimeException('All ACP password entry points must share policy and preserve input: ' . $file);
    }
}
foreach ([
    'modules/admin/Controllers/AdminAccessController.php' => 'credentialRules(!$configured)',
    'modules/admin/Controllers/AccountAdminController.php' => 'credentialRules(false)',
    'modules/ucp/Controllers/SecurityController.php' => 'credentialRules(false)',
] as $file => $expected) {
    if (!str_contains((string) file_get_contents($root . '/' . $file), $expected)) {
        throw new RuntimeException('Legacy PIN verification must not enforce new-password lengths.');
    }
}

echo "ACP password contract passed: free-form policy, legacy hashes, whitespace, Unicode, full-length bcrypt and all entry points.\n";
