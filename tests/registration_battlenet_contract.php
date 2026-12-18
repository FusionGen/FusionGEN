<?php

declare(strict_types=1);

// Explicit local-only integration test. Never writes to the configured CMS/Auth databases.
$options = getopt('', ['local-copy', 'connections:']);
if (PHP_SAPI !== 'cli' || !array_key_exists('local-copy', $options) || !isset($options['connections'])) exit(2);
require __DIR__ . '/../vendor/autoload.php';
define('ENVIRONMENT', 'testing');
define('FCPATH', dirname(__DIR__) . '/public/');
require __DIR__ . '/../app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);
require __DIR__ . '/../modules/register/Infrastructure/EmulatorAccountRegistrar.php';
$configurationPath = realpath($options['connections']);
if ($configurationPath === false) throw new RuntimeException('An explicit local configuration is required.');
$configurationHash = hash_file('sha256', $configurationPath);
$configuration = FusionGen\Configuration\EncryptedConnectionConfiguration::read($configurationPath);
$connection = $configuration['default'];
if (!in_array($connection['hostname'], ['localhost', '127.0.0.1', '::1'], true)) throw new RuntimeException('Local server required.');
$control = FusionGen\Installation\V2UpgradeJob::connect($connection, true);
$databaseName = 'fg_registration_test_' . bin2hex(random_bytes(6));
$check = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$db = null;
$created = false;
try {
    $control->query('CREATE DATABASE `' . $databaseName . '` CHARACTER SET utf8mb4');
    $created = true;
    $emulator = FusionGen\Emulators\EmulatorRegistry::for('skyfire');
    $check($emulator->column('battlenet_accounts', 'salt') === 'salt'
        && $emulator->column('battlenet_accounts', 'verifier') === 'verifier', 'SkyFire Battle.net columns must match its current schema.');
    foreach (['sph', 'srp6_v1', 'srp6_v2', 'battle-disabled', 'insert-fails', 'link-fails', 'zero-id'] as $scenario) {
        $db = FusionGen\Installation\V2UpgradeJob::connect(array_replace($connection, ['database' => $databaseName]), true);
        foreach (['daily_signups', 'account', 'battlenet_accounts'] as $table) $db->query('DROP TABLE IF EXISTS `' . $table . '`');
        $linkConstraint = $scenario === 'link-fails' ? ' CHECK (battlenet_account = 0)' : '';
        $db->query('CREATE TABLE account (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(32) NOT NULL UNIQUE, email VARCHAR(100) NOT NULL UNIQUE,
            verifier VARBINARY(32) NOT NULL, salt VARBINARY(32) NOT NULL,
            expansion INT NOT NULL, joindate DATETIME NOT NULL, last_ip VARCHAR(45) NOT NULL,
            battlenet_account INT UNSIGNED NOT NULL DEFAULT 0' . $linkConstraint . ',
            battlenet_index INT NOT NULL DEFAULT 0) ENGINE=InnoDB AUTO_INCREMENT=41');
        $idDefinition = $scenario === 'zero-id' ? 'INT UNSIGNED NOT NULL DEFAULT 0 PRIMARY KEY' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $db->query('CREATE TABLE battlenet_accounts (id ' . $idDefinition . ',
            email VARCHAR(100) NOT NULL UNIQUE, last_ip VARCHAR(45) NOT NULL,
            joindate DATETIME NOT NULL, sha_pass_hash VARCHAR(64) NULL,
            salt VARBINARY(32) NULL, verifier VARBINARY(256) NULL, srp_version INT NULL) ENGINE=InnoDB');
        $db->query('CREATE TABLE daily_signups (date DATE PRIMARY KEY, amount INT NOT NULL) ENGINE=InnoDB');
        $db->table('battlenet_accounts')->insert(['id' => 41, 'email' => 'EXISTING@EXAMPLE.INVALID',
            'last_ip' => '127.0.0.1', 'joindate' => '2026-01-01 00:00:00']);
        if ($scenario !== 'zero-id') $db->query('ALTER TABLE battlenet_accounts AUTO_INCREMENT=9001');
        $email = $scenario === 'insert-fails' ? 'existing@example.invalid' : 'new@example.invalid';
        $scheme = in_array($scenario, ['srp6_v1', 'srp6_v2'], true) ? $scenario : 'sph';
        $registrar = new Modules\Register\Infrastructure\EmulatorAccountRegistrar($db, $db, $emulator, $scenario !== 'battle-disabled', $scheme);
        $accountId = $registrar->create('NewPlayer', $email, 'FixturePass42', '127.0.0.1', 4);
        $failure = in_array($scenario, ['insert-fails', 'link-fails', 'zero-id'], true);
        if ($failure) {
            $check($accountId === null && $db->table('account')->countAllResults() === 0
                && $db->table('battlenet_accounts')->countAllResults() === 1
                && $db->table('daily_signups')->countAllResults() === 0, 'Registration must roll back atomically: ' . $scenario);
        } else {
            $check($accountId === 41, 'WoW account ID was changed.');
            $account = $db->table('account')->where('id', 41)->get()->getRowArray();
            $check((int) $account['battlenet_account'] === ($scenario === 'battle-disabled' ? 0 : 9001), 'Battle.net must use its own generated ID.');
            if ($scenario !== 'battle-disabled') {
                $battle = $db->table('battlenet_accounts')->where('id', 9001)->get()->getRowArray();
                $check($battle['email'] === 'NEW@EXAMPLE.INVALID' && (int) $account['battlenet_index'] === 1, 'Battle.net link is incorrect.');
                if ($scheme !== 'sph') $check(strlen($battle['salt']) === 32 && strlen($battle['verifier']) > 0
                    && (int) $battle['srp_version'] === ($scheme === 'srp6_v1' ? 1 : 2), 'Battle.net SRP credentials used incorrect columns.');
            }
        }
        $check($db->table('battlenet_accounts')->where('id', 41)->get()->getRowArray()['email'] === 'EXISTING@EXAMPLE.INVALID', 'Existing Battle.net account was modified.');
        $db->close();
        $db = null;
    }
    foreach ([true, false] as $hasRegistrationEmail) {
        $db = FusionGen\Installation\V2UpgradeJob::connect(array_replace($connection, ['database' => $databaseName]), true);
        $db->query('DROP TABLE account');
        $registrationEmail = $hasRegistrationEmail ? ', reg_mail VARCHAR(255) NOT NULL' : '';
        $db->query('CREATE TABLE account (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(32) NOT NULL UNIQUE, email VARCHAR(254) NOT NULL,
            sha_pass_hash VARCHAR(40) NOT NULL, expansion INT NOT NULL,
            joindate DATETIME NOT NULL, last_ip VARCHAR(' . ($hasRegistrationEmail ? 15 : 45) . ') NOT NULL'
            . $registrationEmail . ') ENGINE=InnoDB');
        $legacy = FusionGen\Emulators\EmulatorRegistry::for('skyfire_old');
        $registrar = new Modules\Register\Infrastructure\EmulatorAccountRegistrar($db, $db, $legacy);
        $ipv6 = '2001:db8:abcd:1234::42';
        $id = $registrar->create('LegacyPlayer', 'Legacy@Example.Invalid', 'FixturePass42', $ipv6, 4);
        $check($id !== null, 'Legacy SkyFire registration failed.');
        $row = $db->table('account')->where('id', $id)->get()->getRowArray();
        $check($row['email'] === 'legacy@example.invalid'
            && (!$hasRegistrationEmail || $row['reg_mail'] === $row['email']), 'Registration email was not saved.');
        $check($row['last_ip'] === ($hasRegistrationEmail ? '0.0.0.0' : $ipv6), 'Account IP does not fit the realm schema.');
        $db->close();
        $db = null;
    }
    $check(hash_file('sha256', $configurationPath) === $configurationHash, 'Running configuration changed.');
    echo "Registration integration passed: Battle.net atomicity, legacy SkyFire registration email and IP column compatibility.\n";
} finally {
    $db?->close();
    if ($created && preg_match('/^fg_registration_test_[a-f0-9]{12}$/D', $databaseName)) $control->query('DROP DATABASE `' . $databaseName . '`');
    $control->close();
}
