<?php

declare(strict_types=1);

use Modules\Admin\Services\DatabaseBackupCatalog;
use Modules\Admin\Services\DatabaseBackupStore;
use Modules\Admin\Services\DatabaseBackupPolicies;
use Modules\Admin\Services\DatabaseBackupService;
use Modules\Admin\Services\DatabaseBackupDumper;

foreach (['Catalog', 'Store', 'Policies', 'Service', 'Dumper'] as $class) require __DIR__ . '/../modules/admin/Services/DatabaseBackup' . $class . '.php';
function log_message(string $level, string $message, array $context = []): void
{
    if (str_contains(json_encode($context), 'SECRET')) throw new RuntimeException('Secret leaked into logs.');
}
function check(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
function mustFail(callable $callback): void
{
    try { $callback(); } catch (Throwable) { return; }
    throw new RuntimeException('Expected rejection.');
}
$temporary = sys_get_temp_dir() . '/fusiongen-backups-' . bin2hex(random_bytes(8));
mkdir($temporary, 0700);
$store = new DatabaseBackupStore($temporary . '/backups', $temporary);
$decryptions = 0;
$cms = ['hostname' => 'localhost', 'database' => 'cms', 'username' => 'operator', 'password' => 'SECRET', 'DBDriver' => 'MySQLi'];
$auth = array_replace($cms, ['database' => 'auth']);
$realm = ['id' => 1, 'realmName' => '<Test>', 'hostname' => 'localhost', 'username' => 'operator',
    'password' => 'encrypted:SECRET', 'char_database' => 'chars', 'world_database' => 'world'];
$catalog = new DatabaseBackupCatalog($cms, $auth, [$realm, array_replace($realm, ['id' => 2, 'realmName' => 'Other'])],
    static function () use (&$decryptions): string { $decryptions++; return 'SECRET'; });
check(count($catalog->all()) === 4, 'Shared character/world databases must be deduplicated.');
check($decryptions === 0, 'Listing must not decrypt realm secrets.');
check(!str_contains(json_encode($catalog->all()), 'SECRET'), 'Catalog view exposed a secret.');
$same = new DatabaseBackupCatalog($cms, array_replace($cms, ['username' => 'other']), [], static fn (): string => '');
check(count($same->all()) === 1 && count($same->all()[0]['uses']) === 2, 'Auth shared with CMS must use one policy.');
$policies = new DatabaseBackupPolicies($store, ['automatic' => true, 'interval_hours' => 12, 'max_keep' => 6]);
$defaults = $policies->all($catalog->all());
check(count(array_filter($defaults, static fn (array $p): bool => $p['enabled'])) === 1, 'New realm backups must default disabled.');
foreach ([['interval_minutes' => 0, 'max_keep' => 1], ['interval_minutes' => [], 'max_keep' => 1],
    ['interval_minutes' => 1, 'max_keep' => 1001], ['interval_minutes' => '1;DROP', 'max_keep' => 1]] as $invalid) {
    mustFail(static fn () => DatabaseBackupPolicies::validate($invalid));
}
$settings = $defaults;
foreach ($settings as &$policy) $policy = ['enabled' => true, 'interval_minutes' => 60, 'max_keep' => 2];
unset($policy);
check(DatabaseBackupPolicies::validate($settings[array_key_first($settings)] + ['lock_tables' => true])
    === $settings[array_key_first($settings)], 'Retired lock policy must be ignored.');
// Simulate upgrading an existing installation without resaving settings first.
$legacySettings = array_map(static fn (array $p): array => $p + ['lock_tables' => true], $settings);
$store->write('policies.json', $legacySettings);
check($policies->all($catalog->all()) === $settings, 'Legacy lock settings survived policy loading.');
$policies->save($settings, $catalog->all());
check(!str_contains(file_get_contents($store->path('policies.json')), 'lock_tables'), 'Retired lock policy was persisted.');
mustFail(static fn () => $policies->save($settings + ['foreign' => []], $catalog->all()));
check(!str_contains(file_get_contents($store->path('policies.json')), 'SECRET'), 'Policies contain credentials.');
$failure = false; $dumps = 0;
$service = new DatabaseBackupService($catalog, $store, $policies,
    static function (array $config, array $policy, DatabaseBackupStore $store, string $name) use (&$failure, &$dumps): void {
        $dumps++;
        $handle = $store->create($name);
        fwrite($handle, "CREATE TABLE fixture(id INT);\n"); fclose($handle);
        if ($failure) throw new RuntimeException('SECRET connection details');
    }, str_repeat('k', 32));
try {
    // Resolve the same bundled native client in both CLI and Apache SAPIs (including spaces).
    $xamppFixture = $temporary . '/xampp fixture';
    mkdir($xamppFixture . '/mysql/bin', 0700, true);
    $fixtureBinary = $xamppFixture . '/mysql/bin/mysqldump.exe';
    file_put_contents($fixtureBinary, 'path-discovery-fixture');
    try {
        foreach (['/php/php.exe', '/apache/bin/httpd.exe'] as $phpBinary) {
            check(DatabaseBackupDumper::detectBinary($xamppFixture . $phpBinary) === $fixtureBinary, 'XAMPP client detection failed for ' . $phpBinary);
        }
    } finally {
        unlink($fixtureBinary); rmdir($xamppFixture . '/mysql/bin'); rmdir($xamppFixture . '/mysql'); rmdir($xamppFixture);
    }
    check(count($service->run(true)['due']) === 4 && $dumps === 0, 'Dry-run executed a dump.');
    $lock = $store->lock('runner.lock');
    check($service->run()['busy'], 'Overlapping worker was not stopped.');
    // Queue submission must not wait for the long-running worker lock.
    $id = $catalog->all()[0]['id'];
    $service->queue($id);
    flock($lock, LOCK_UN); fclose($lock);
    check(count($service->run()['completed']) === 4, 'Not all databases completed independently.');
    check($service->run()['due'] === [], 'Intervals must not rerun completed targets early.');
    foreach (range(1, 3) as $_) { $service->queue($id); check($service->run()['completed'] === [$id], 'Manual target selection escaped scope.'); }
    check(count($service->records($id)) === 2, 'Per-database retention not applied.');
    foreach (array_slice($catalog->all(), 1) as $target) check(count($service->records($target['id'])) === 1, 'Other target was pruned.');
    $record = $service->records($id)[0];
    check(is_file($service->download($id, $record['name'])), 'Signed download rejected.');
    mustFail(static fn () => $service->download($id, '../policies.json'));
    mustFail(static fn () => $service->queue(str_repeat('0', 64)));
    mustFail(static fn () => $store->path('../escape'));
    $before = array_column($service->records($id), 'name');
    $failure = true; $service->queue($id);
    check($service->run()['failed'] === [$id], 'Failure not recorded.');
    check(array_column($service->records($id), 'name') === $before, 'Failure rotated old backups.');
    check($store->read($id . '.state.json')['code'] === 'backup_failed', 'Raw exception leaked into state.');
    $failure = false;
    // Lowering a limit is non-destructive until a subsequent successful dump.
    $settings[$id]['max_keep'] = 1;
    $policies->save($settings, $catalog->all());
    check(count($service->records($id)) === 2, 'Saving policy unexpectedly deleted data.');
    $service->run();
    check(count($service->records($id)) === 1, 'Successful retry did not rotate.');
    $record = $service->records($id)[0];
    $path = $service->download($id, $record['name']);
    $original = file_get_contents($path);
    file_put_contents($path, str_repeat('x', strlen($original)));
    mustFail(static fn () => $service->download($id, $record['name']));
    file_put_contents($path, $original);
    $metadata = $store->read($record['name'] . '.backup.json');
    $metadata['target'] = str_repeat('0', 64);
    $store->write($record['name'] . '.backup.json', $metadata);
    check($service->records($id) === [], 'Tampered manifest was trusted.');

    $ini = DatabaseBackupDumper::optionFile($cms + ['encrypt' => ['ssl_ca' => 'cert.pem', 'ssl_verify' => true]]);
    check(str_contains($ini, 'ssl-verify-server-cert="1"'), 'TLS verification was discarded.');
    check(str_contains($ini, 'loose-ssl-mode="VERIFY_IDENTITY"') && !str_contains($ini, 'skip-ssl'), 'Verified TLS must not downgrade.');
    $requiredTls = DatabaseBackupDumper::optionFile($cms + ['encrypt' => true]);
    check(str_contains($requiredTls, 'loose-ssl-mode="REQUIRED"') && !str_contains($requiredTls, 'skip-ssl'), 'Required TLS must stay required.');
    $noTls = DatabaseBackupDumper::optionFile($cms + ['encrypt' => false]);
    check(str_contains($noTls, 'loose-skip-ssl="1"') && str_contains($noTls, 'loose-ssl-mode="DISABLED"'), 'Explicit disabled TLS must be honored by both client families.');
    $ini = DatabaseBackupDumper::optionFile(array_replace($cms, ['password' => "quote\"\n[evil]\npassword=other\\"]));
    check(!str_contains($ini, "\n[evil]"), 'Option-file injection was possible.');
    $dumper = new DatabaseBackupDumper('malicious.cmd', 1);
    mustFail(static fn () => $dumper->dump($cms, [], $store, 'bad.part'));
    check(!is_file($store->path('bad.part')), 'Invalid executable created a dump.');

    foreach (['en', 'de', 'fr', 'es', 'ro'] as $locale) {
        $language = require __DIR__ . '/../modules/admin/Language/' . $locale . '/Admin.php';
        check(count($language['databaseBackups']) >= 20, 'Incomplete translation.');
    }
    $routes = file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
    check(str_contains($routes, 'permission:admin.manage_backups'), 'Missing backup permission.');
    check(!str_contains(file_get_contents(__DIR__ . '/../modules/admin/Config/Events.php'), "'automaticBackupScheduler')->schedule()"), 'Visitor backup runner is still active.');
    echo "Per-database backups contract passed: discovery/dedup, forms, isolation, intervals, lock, retention, failure, integrity and credential safety.\n";
} finally {
    foreach (glob($temporary . '/backups/*') ?: [] as $file) if (is_file($file) || is_link($file)) unlink($file);
    foreach (glob($temporary . '/backups/.*') ?: [] as $file) if (is_file($file)) unlink($file);
    rmdir($temporary . '/backups'); rmdir($temporary);
}
