<?php

declare(strict_types=1);

// php tests/v2_upgrade_contract.php --local-copy --connections=C:/xampp/htdocs/app/Config/connections.php
if (PHP_SAPI !== 'cli' || !in_array('--local-copy', $argv, true)) exit(2);
require __DIR__ . '/../vendor/autoload.php';
define('ENVIRONMENT', 'development'); define('FCPATH', dirname(__DIR__) . '/public/');
require __DIR__ . '/../app/Config/Paths.php'; $paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php'; CodeIgniter\Boot::bootConsole($paths);
$configurationPath = '';
foreach ($argv as $argument) if (str_starts_with($argument, '--connections=')) $configurationPath = substr($argument, 14);
if (!is_file($configurationPath)) throw new RuntimeException('An explicit local connections.php is required.');
$configurationHash = hash_file('sha256', $configurationPath);
$cfg = FusionGen\Configuration\EncryptedConnectionConfiguration::read($configurationPath);
if (!in_array($cfg['default']['hostname'], ['localhost', '127.0.0.1', '::1'], true)) throw new RuntimeException('Local server required.');
$control = FusionGen\Installation\V2UpgradeJob::connect($cfg['default'], true);
$prefix = 'fg_v2_contract_' . bin2hex(random_bytes(6));
$directory = sys_get_temp_dir() . '/' . $prefix;
mkdir($directory, 0700);
$created = [];
$make = static function (string $suffix) use ($prefix, $control, &$created, $cfg): array {
    $name = $prefix . '_' . $suffix;
    $control->query('CREATE DATABASE `' . $name . '` CHARACTER SET utf8mb4');
    $created[] = $name;
    return array_replace($cfg['default'], ['database' => $name]);
};
$expect = static function (callable $call, string $key): void {
    try { $call(); } catch (RuntimeException $error) { if ($error->getMessage() === $key) return; throw $error; }
    throw new RuntimeException('Missing guard: ' . $key);
};
$check = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$jobs = new FusionGen\Installation\V2UpgradeJob($directory);
$source = null; $target = null; $auth = null;
try {
    $lockPath = $directory.'/installed.lock';
    file_put_contents($lockPath, "installed\n");
    $lockedController = new App\Controllers\InstallerController();
    (new ReflectionProperty($lockedController, 'state'))->setValue($lockedController, new FusionGen\Installation\InstallationState($lockPath));
    foreach (['upgradeForm', 'startUpgrade', 'advanceUpgrade', 'activateUpgrade'] as $method) {
        $blocked = false;
        try { $lockedController->{$method}(); }
        catch (CodeIgniter\Exceptions\PageNotFoundException) { $blocked = true; }
        $check($blocked, 'Installed application exposed upgrade method: '.$method);
    }
    $sourceConfig = $make('source');
    $source = FusionGen\Installation\V2UpgradeJob::connect($sourceConfig, true);
    $authConfig = $make('auth');
    $auth = FusionGen\Installation\V2UpgradeJob::connect($authConfig, true);
    $auth->query('CREATE TABLE account (id INT NOT NULL PRIMARY KEY, expansion TINYINT UNSIGNED NOT NULL)');
    $auth->query('INSERT INTO account (id, expansion) VALUES (1001, 0), (1002, 2), (1003, 4)');
    $beforeExpansion = $auth->table('account')->orderBy('id')->get()->getResultArray();
    foreach ((new FusionGen\Installation\SqlStatementReader())->fromFile(__DIR__ . '/fixtures/v2_cms_schema.sql') as $sql) $source->query($sql);
    $source->table('account_data')->insert(['id'=>1001,'vp'=>234,'dp'=>567,'nickname'=>'Fixture']);
    $source->table('acl_groups')->insert(['id'=>9,'name'=>'Fixture staff']);
    $source->table('acl_roles')->insert(['name'=>'fixture_role','module'=>'forum']);
    $source->table('acl_group_roles')->insert(['group_id'=>9,'role_name'=>'fixture_role','module'=>'forum']);
    $source->table('acl_roles_permissions')->insert(['role_name'=>'fixture_role','permission_name'=>'fixture_read','module'=>'forum','value'=>1]);
    $source->table('acl_account_groups')->insert(['account_id'=>1001,'group_id'=>9]);
    $source->table('realms')->insert(['id'=>1,'realmName'=>'Fixture realm','emulator'=>'trinity_rbac_soap',
        'char_database'=>$prefix.'_characters','world_database'=>$prefix.'_world','password'=>'fixture-secret',
        'username'=>'fixture-base', 'override_username_char'=>'fixture-char',
        'override_username_world'=>'fixture-world', 'console_username'=>'fixture-console']);
    $source->table('realms')->insert(['id'=>2,'realmName'=>'Legacy SkyFire fixture','emulator'=>'mop_soap',
        'char_database'=>$prefix.'_characters','world_database'=>$prefix.'_world','password'=>'fixture-secret',
        'username'=>'fixture-base', 'console_username'=>'fixture-console']);
    $source->table('pages')->insert(['id'=>1,'identifier'=>'fixture','name'=>'{"german":"Übersicht","english":"Overview"}', 'content'=>'<p>Fixture content</p>']);
    $source->table('pages')->insert(['id'=>2,'identifier'=>'canonical','name'=>'{"de":"Bewahren","en":"Keep"}', 'content'=>'{"de":"Inhalt"}']);
    $source->query('CREATE TABLE custom_rewards (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, payload VARBINARY(20) NULL) ENGINE=MyISAM');
    $source->query('INSERT INTO custom_rewards VALUES (0, ?), (1, NULL)', ["\x00\xff\x01"]);
    $source->query("INSERT INTO data_mop_18414_itemarmorquality VALUES (0, '0.9', '0.95', b'1', '1.10', '1.37', '1.37', '1.37', 1)");
    $source->resetDataCache();
    $targetConfig = $make('target');
    $expect(fn () => $jobs->start($sourceConfig, $sourceConfig, $cfg['account']), 'upgradeSameDatabase');
    $expect(fn () => $jobs->start($sourceConfig, $targetConfig, $targetConfig), 'upgradeSameDatabase');
    $id = $jobs->start($sourceConfig, $targetConfig, $authConfig);
    $expect(fn () => $jobs->start($sourceConfig, $targetConfig, $cfg['account']), 'upgradeTargetNotEmpty');
    $expect(fn () => $jobs->activate($id, new FusionGen\Installation\ConnectionConfigurationWriter($directory.'/not-ready.php')), 'upgradeNotReady');
    $lock = fopen($directory.'/'.$id.'.json.lock', 'c'); flock($lock, LOCK_EX);
    $expect(fn () => $jobs->advance($id), 'upgradeBusy'); flock($lock, LOCK_UN); fclose($lock);
    do { $report = $jobs->advance($id); $check($report['phase'] !== 'failed', 'Fixture migration: '.$report['error']); } while ($report['phase'] !== 'ready');
    $target = FusionGen\Installation\V2UpgradeJob::connect($targetConfig, true);
    $check($target->table('realms')->where('id', 2)->get()->getRowArray()['emulator'] === 'skyfire_old',
        'Legacy SkyFire import must preserve the SHA-1 authentication scheme');
    $check($target->table('account_data')->select('id,vp,dp')->get()->getRowArray() === ['id'=>'1001','vp'=>'234','dp'=>'567'], 'Balances changed');
    $check($target->table('custom_rewards')->where('id', 0)->get()->getRowArray()['payload'] === "\x00\xff\x01", 'Binary data / zero IDs lost');
    $check((int) $target->table('data_mop_18414_itemarmorquality')->get()->getRowArray()['value_2'] === 1, 'BIT value lost');
    $check($target->table('acl_group_permissions')->where(['group_id'=>9,'module'=>'forum','permission_name'=>'fixture_read','value'=>1])->countAllResults() === 1, 'ACL grant lost');
    $check($target->table('fg_v2_legacy_acl_group_roles')->countAllResults() === 1, 'Legacy ACL audit copy missing');
    $page = $target->table('pages')->get()->getRowArray();
    $check(json_decode($page['name'], true)['de'] === 'Übersicht', 'Page translation lost');
    $check(json_decode($target->table('pages')->where('id',2)->get()->getRowArray()['name'], true)['de'] === 'Bewahren', 'Canonical page translation lost');
    $jobs->activate($id, new FusionGen\Installation\ConnectionConfigurationWriter($directory.'/connections.php'));
    $privateConfig = FusionGen\Configuration\EncryptedConnectionConfiguration::read($directory.'/connections.php');
    $check($privateConfig['account']['database'] === $authConfig['database'], 'Upgrade did not retain the authentication connection');
    $siteConfig = $directory.'/fusion.php';
    (new FusionGen\Installation\FusionConfigurationWriter($siteConfig, APPPATH.'Config/fusion.php.dist'))
        ->write('Fixture v2 upgrade', '', 'https://upgrade.example.test/', 4);
    $check((require $siteConfig)['max_expansion'] === 4, 'Upgraded registration default was not persisted');
    $check($auth->table('account')->orderBy('id')->get()->getResultArray() === $beforeExpansion,
        'The upgrade or installer settings modified existing authentication accounts');
    $cipher = (new FusionGen\Installation\V2UpgradeMigrator($target, substr($privateConfig['encryption']['key'],7)))->cipher();
    $realm = $target->table('realms')->get()->getRowArray();
    $check($cipher->decrypt($realm['password'],1,'password') === 'fixture-secret', 'Realm credentials cannot be decrypted');
    foreach (['username'=>'fixture-base', 'override_username_char'=>'fixture-char',
        'override_username_world'=>'fixture-world', 'console_username'=>'fixture-console'] as $field=>$username) {
        $check($cipher->isEncrypted($realm[$field]) && $cipher->decrypt($realm[$field],1,$field) === $username,
            'Upgraded realm username cannot be decrypted: '.$field);
    }
    $check($source->table('realms')->where('id',1)->get()->getRowArray()['username'] === 'fixture-base',
        'Upgrade changed the source realm username');
    $runner = new CodeIgniter\Database\MigrationRunner(new Config\Migrations(), $target);
    $runner->setNamespace('App');
    $history = array_map([$runner, 'getObjectUid'], $runner->getHistory('default'));
    foreach ($runner->findMigrations() as $migration) {
        $check(in_array($runner->getObjectUid($migration), $history, true), 'Migration history would replay an applied migration');
    }
    $state = json_decode(file_get_contents($directory.'/'.$id.'.json'), true);
    $check(!isset($state['source'], $state['key']), 'Credentials retained after activation');
    // Unknown SQL objects are rejected without touching the empty target.
    $source->query('CREATE VIEW unsupported_view AS SELECT id FROM account_data');
    $rejectConfig = $make('reject');
    $expect(fn () => $jobs->start($sourceConfig, $rejectConfig, $cfg['account']), 'upgradeUnsupportedObjects');
    $source->query('DROP VIEW unsupported_view');
    // A source change after its first copied page must stop the import and must not change config.
    $changedConfig = $make('changed');
    $changedId = $jobs->start($sourceConfig, $changedConfig, $cfg['account']);
    $jobs->advance($changedId);
    $source->table('account_data')->where('id',1001)->update(['vp'=>235]);
    do { $changedReport = $jobs->advance($changedId); } while (!in_array($changedReport['phase'], ['failed','ready'], true));
    $check($changedReport['phase'] === 'failed' && $changedReport['error'] === 'upgradeSourceChanged', 'Source-change guard failed');
    $expect(fn () => $jobs->activate($changedId, new FusionGen\Installation\ConnectionConfigurationWriter($directory.'/must-not-exist.php')), 'upgradeNotReady');
    $check(!is_file($directory.'/must-not-exist.php'), 'Failed import activated');
    // Detect a crash between a write and checkpoint; do not silently repeat a batch.
    $interruptedConfig = $make('interrupted');
    $interruptedId = $jobs->start($sourceConfig, $interruptedConfig, $cfg['account']);
    $statePath = $directory.'/'.$interruptedId.'.json';
    $state = json_decode(file_get_contents($statePath), true); $state['pending'] = true;
    file_put_contents($statePath, json_encode($state));
    $check($jobs->advance($interruptedId)['error'] === 'upgradeInterrupted', 'Interrupted write replayed');
    $check(hash_file('sha256', $configurationPath) === $configurationHash, 'Running installation configuration changed');
    echo "v2 upgrade contracts passed: balances, zero IDs, BIT/binary data, ACL, translations, realm encryption, guards, interruption and isolated activation.\n";
} finally {
    $target?->close(); $source?->close(); $auth?->close();
    foreach ($created as $database) {
        if (!preg_match('/^fg_v2_contract_[a-f0-9]{12}_[a-z]+$/D', $database)) throw new LogicException('Unsafe cleanup target');
        $control->query('DROP DATABASE `' . $database . '`');
    }
    // Only files generated by this explicitly disposable test, never a user directory.
    foreach (glob($directory.'/*') ?: [] as $file) if (is_file($file) && !is_link($file)) unlink($file);
    rmdir($directory);
}
