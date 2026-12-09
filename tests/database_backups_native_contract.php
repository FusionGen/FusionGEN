<?php

declare(strict_types=1);

use Modules\Admin\Services\DatabaseBackupCatalog;
use Modules\Admin\Services\DatabaseBackupStore;
use Modules\Admin\Services\DatabaseBackupPolicies;
use Modules\Admin\Services\DatabaseBackupService;
use Modules\Admin\Services\DatabaseBackupDumper;

/** Opt-in, local-only native-client test. Never reads/dumps/restores the site's real databases. */
if (($argv[1] ?? '') !== '--integration' || !is_file($argv[2] ?? '')) {
    echo "Usage: php tests/database_backups_native_contract.php --integration /private/path/connections.php\n";
    exit(0);
}
require __DIR__ . '/database_backups_contract.php';
require_once __DIR__ . '/../app/FusionGen/Configuration/EncryptedConnectionConfiguration.php';
$configuration = FusionGen\Configuration\EncryptedConnectionConfiguration::read($argv[2]);
$config = $configuration['default'];
if (!in_array($config['hostname'], ['localhost', '127.0.0.1'], true)) throw new RuntimeException('Integration fixture is local-only.');
$db = new mysqli($config['hostname'], $config['username'], $config['password'], '', (int) ($config['port'] ?? 3306));
$name = 'fusiongen_backup_test_' . bin2hex(random_bytes(8));
$temp = sys_get_temp_dir() . '/fusiongen-native-backups-' . bin2hex(random_bytes(8));
mkdir($temp, 0700);
$created = false;
try {
    $db->query('CREATE DATABASE `' . $name . '`'); $created = true;
    $db->select_db($name);
    $db->query('CREATE TABLE fixture (id INT PRIMARY KEY, label VARCHAR(30)) ENGINE=InnoDB');
    $db->query("INSERT INTO fixture VALUES (1, 'fixture-value')");
    $db->query('CREATE TABLE nontransactional_fixture (id INT PRIMARY KEY, label VARCHAR(30)) ENGINE=MyISAM');
    $db->query("INSERT INTO nontransactional_fixture VALUES (1, 'myisam-value')");
    $db->query("CREATE TRIGGER fixture_trigger BEFORE INSERT ON fixture FOR EACH ROW SET NEW.label = COALESCE(NEW.label, 'test')");
    $db->query('CREATE PROCEDURE fixture_proc() SELECT 1');
    $db->query('CREATE EVENT fixture_event ON SCHEDULE EVERY 1 DAY DISABLE DO SELECT 1');
    $target = array_replace($config, ['database' => $name, 'DBDriver' => 'MySQLi', 'DSN' => '', 'failover' => []]);
    $catalog = new DatabaseBackupCatalog($target, [], [], static fn (): string => '');
    $store = new DatabaseBackupStore($temp . '/backups', $temp);
    $policies = new DatabaseBackupPolicies($store, ['automatic' => true, 'interval_hours' => 12, 'max_keep' => 1]);
    $binary = PHP_OS_FAMILY === 'Windows' ? 'C:/xampp/mysql/bin/mysqldump.exe' : '/usr/bin/mariadb-dump';
    $dumper = new DatabaseBackupDumper($binary, 15);
    $service = new DatabaseBackupService($catalog, $store, $policies, $dumper->dump(...), str_repeat('i', 32));
    $id = $catalog->all()[0]['id'];
    check($service->run()['completed'] === [$id], 'Native client dump did not complete.');
    $record = $service->records($id)[0];
    $sql = file_get_contents($service->download($id, $record['name']));
    foreach (['fixture-value', 'myisam-value', 'fixture_trigger', 'fixture_proc', 'fixture_event'] as $expected) {
        check(str_contains($sql, $expected), 'Native dump omitted fixture data or stored objects.');
    }
    // A stale lock-enabled policy must not require global locks. This user has export-only grants.
    $limitedUser = 'fg_dump_' . bin2hex(random_bytes(6));
    $limitedPassword = bin2hex(random_bytes(24));
    // TCP-connected disposable CI services need a remote fixture account, not a
    // Unix-socket-only localhost account. Grants remain limited to the fixture DB.
    $limitedAccount = "'" . $limitedUser . "'@'" . ($config['hostname'] === 'localhost' ? 'localhost' : '%') . "'";
    $db->query("CREATE USER " . $limitedAccount . " IDENTIFIED BY '" . $limitedPassword . "'");
    try {
        $db->query("GRANT SELECT, SHOW VIEW, TRIGGER, EVENT ON `" . $name . "`.* TO " . $limitedAccount);
        // Older MySQL/MariaDB reads mysql.proc; MySQL 8 uses SHOW_ROUTINE instead.
        // Neither grant permits global/table read locks.
        $hasProcTable = (int) $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'mysql' AND TABLE_NAME = 'proc'")->fetch_row()[0] > 0;
        $db->query($hasProcTable
            ? "GRANT SELECT ON mysql.proc TO " . $limitedAccount
            : "GRANT SHOW_ROUTINE ON *.* TO " . $limitedAccount);
        $limited = array_replace($target, ['username' => $limitedUser, 'password' => $limitedPassword]);
        $dumper->dump($limited, ['lock_tables' => true], $store, 'limited.sql');
        check(str_contains(file_get_contents($store->path('limited.sql')), 'myisam-value'), 'Mixed-engine export required locking privileges.');
    } finally { $db->query("DROP USER " . $limitedAccount); }
    $bad = new DatabaseBackupCatalog(array_replace($target, ['password' => bin2hex(random_bytes(16))]), [], [], static fn (): string => '');
    $failed = new DatabaseBackupService($bad, $store, $policies, $dumper->dump(...), str_repeat('i', 32));
    $failed->queue($id);
    check($failed->run()['failed'] === [$id], 'Invalid native credentials did not fail closed.');
    check(count($failed->records($id)) === 1, 'Native failure removed a completed backup.');
    // Hold only the disposable fixture table, so the native client's SELECT must wait.
    $db->query('LOCK TABLES fixture WRITE');
    try {
        $timeoutDumper = new DatabaseBackupDumper($binary, 1);
        $timed = new DatabaseBackupService($catalog, $store, $policies, $timeoutDumper->dump(...), str_repeat('i', 32));
        check($timed->run()['failed'] === [$id], 'Blocked native client did not time out.');
        check($store->read($id . '.state.json')['code'] === 'backup_client_timeout', 'Timeout classification missing.');
    } finally { $db->query('UNLOCK TABLES'); }
    check((glob($temp . '/backups/*.cnf') ?: []) === [], 'Native credentials file was left behind.');
    check((glob($temp . '/backups/*.err') ?: []) === [], 'Native diagnostic file was left behind.');
    check((glob($temp . '/backups/*.part') ?: []) === [], 'Partial native dump was left behind.');
    echo "Native database backup integration passed: mixed InnoDB/MyISAM data without locking privileges, trigger, routine, event, failure/timeout isolation and private temporary-file cleanup. No restore executed.\n";
} finally {
    if ($created && preg_match('/^fusiongen_backup_test_[a-f0-9]{16}$/D', $name) === 1) $db->query('DROP DATABASE `' . $name . '`');
    $db->close();
    foreach (glob($temp . '/backups/*') ?: [] as $file) if (is_file($file)) unlink($file);
    foreach (glob($temp . '/backups/.*') ?: [] as $file) if (is_file($file)) unlink($file);
    if (is_dir($temp . '/backups')) rmdir($temp . '/backups');
    rmdir($temp);
}
