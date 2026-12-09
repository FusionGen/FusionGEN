<?php

declare(strict_types=1);

use FusionGen\Installation\{CmsSchemaInstaller, CmsSchemaVerifier, NativeMigrationInstaller, SqlStatementReader, V2UpgradeJob};

$options = getopt('', ['local-copy', 'connections:']);
if (PHP_SAPI !== 'cli' || !array_key_exists('local-copy', $options) || !isset($options['connections'])) exit(2);
require __DIR__ . '/../vendor/autoload.php';
$private = sys_get_temp_dir() . '/fg-install-sandbox-' . bin2hex(random_bytes(6));
mkdir($private . '/app', 0700, true);
register_shutdown_function(static function () use ($private): void {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($private, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isDir() && !$file->isLink()) rmdir($file->getPathname()); else unlink($file->getPathname());
    }
    rmdir($private);
});
// Migrations may update connections.php. Give them a private application root;
// never temporarily replace the developer's or operator's configuration.
foreach (['Config', 'Database/Migrations'] as $directory) {
    $source = dirname(__DIR__) . '/app/' . $directory;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!$file->isFile() || $file->isLink() || $file->getExtension() !== 'php'
            || in_array($file->getFilename(), ['connections.php', 'connections.key.php'], true)) continue;
        $target = $private . '/app/' . $directory . '/' . substr($file->getPathname(), strlen($source) + 1);
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0700, true);
        copy($file->getPathname(), $target);
    }
}
define('ROOTPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'testing');
define('FCPATH', dirname(__DIR__) . '/public/');
require __DIR__ . '/../app/Config/Paths.php';
$paths = new Config\Paths();
$paths->appDirectory = $private . '/app';
$paths->writableDirectory = $private . '/writable';
mkdir($paths->writableDirectory, 0700, true);
mkdir($paths->writableDirectory . '/cache', 0700, true);
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);
$configuration = FusionGen\Configuration\EncryptedConnectionConfiguration::read($options['connections']);
$config = $configuration['default'];
if (!in_array($config['hostname'], ['localhost', '127.0.0.1', '::1'], true)) throw new RuntimeException('Local server required.');
$control = V2UpgradeJob::connect($config, true);
$name = 'fg_install_test_' . bin2hex(random_bytes(6));
(new FusionGen\Installation\ConnectionConfigurationWriter($private . '/app/Config/connections.php'))->write(
    array_replace($config, ['database' => $name]), $configuration['account'],
);
$created = false; $db = null;
try {
    $control->query('CREATE DATABASE `' . $name . '` CHARACTER SET utf8mb4');
    $created = true;
    $db = V2UpgradeJob::connect(array_replace($config, ['database' => $name]), true);
    $migrations = new CodeIgniter\Database\MigrationRunner(new Config\Migrations(), $db);
    $migrations->setNamespace('App')->setGroup('default');
    $verifier = new CmsSchemaVerifier($db);
    $installer = new CmsSchemaInstaller($db, new SqlStatementReader(), new NativeMigrationInstaller($migrations), $verifier, ROOTPATH . 'install/SQL/database.sql');
    if (!$installer->canInitialize()) throw new RuntimeException('Empty fixture rejected.');
    $installer->initialize();
    $verifier->verifyComplete();
    $release = json_decode(file_get_contents(ROOTPATH . 'fusiongen.json'), true, 32, JSON_THROW_ON_ERROR);
    $versions = array_map(static fn ($row) => $row->version, $migrations->getHistory('default'));
    if (!in_array($release['databaseMigration'], $versions, true)) throw new RuntimeException('Fresh installation did not reach release migration: ' . implode(',', $versions));
    $db->table('account_data')->insert(['id' => 999001, 'vp' => 42, 'dp' => 17, 'nickname' => 'Fixture']);
    $installer->initialize();
    $row = $db->table('account_data')->where('id', 999001)->get()->getRowArray();
    if ((int) $row['vp'] !== 42 || (int) $row['dp'] !== 17) throw new RuntimeException('Resuming installer changed balances.');
    require __DIR__ . '/Support/realm_username_encryption.php';
    testRealmUsernameEncryption($db, $config, $name);
    echo "Fresh database installation passed: complete schema, latest migration, safe resume and preserved balances.\n";
} finally {
    $db?->close();
    if ($created && preg_match('/^fg_install_test_[a-f0-9]{12}$/D', $name)) $control->query('DROP DATABASE `' . $name . '`');
    $control->close();
}
