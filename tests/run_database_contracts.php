<?php

declare(strict_types=1);

// Every child creates randomized fixture databases and drops only those fixtures.
$options = getopt('', ['local-copy', 'connections:']);
if (PHP_SAPI !== 'cli' || !array_key_exists('local-copy', $options)) exit(2);
$temporary = null;
$path = $options['connections'] ?? null;
if ($path === null) {
    $host = getenv('FG_TEST_DB_HOST');
    $user = getenv('FG_TEST_DB_USER');
    if (!in_array($host, ['127.0.0.1', 'localhost', '::1'], true) || !is_string($user) || $user === '') {
        fwrite(STDERR, "Explicit local fixture credentials or --connections are required.\n");
        exit(2);
    }
    $connection = ['hostname' => $host, 'username' => $user, 'password' => getenv('FG_TEST_DB_PASSWORD') ?: '',
        'port' => (int) (getenv('FG_TEST_DB_PORT') ?: 3306), 'database' => '', 'DBDriver' => 'MySQLi', 'encrypt' => false];
    $path = $temporary = tempnam(sys_get_temp_dir(), 'fg-db-test-');
    chmod($path, 0600);
    file_put_contents($path, '<?php return ' . var_export(['default' => $connection,
        'account' => array_replace($connection, ['database' => 'fg_auth_reserved'])], true) . ';');
}
$path = realpath($path);
if ($path === false) throw new RuntimeException('Fixture configuration not found.');
$before = hash_file('sha256', $path);
$failed = [];
try {
    foreach (['database_installation_contract.php' => 'Fresh database installation passed:',
        'v2_upgrade_contract.php' => 'v2 upgrade contracts passed:',
        'registration_battlenet_contract.php' => 'Battle.net registration integration passed:',
        'database_backups_native_contract.php' => 'Native database backup integration passed:'] as $test => $completion) {
        $arguments = $test === 'database_backups_native_contract.php'
            ? '--integration ' . escapeshellarg($path)
            : '--local-copy --connections=' . escapeshellarg($path);
        ob_start();
        passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $test) . ' ' . $arguments, $code);
        $output = ob_get_clean();
        echo $output;
        // CI's CLI exception handler can return exit 0. Require positive completion too.
        if ($code !== 0 || !str_contains($output, $completion)) $failed[] = $test;
    }
    if (hash_file('sha256', $path) !== $before) throw new RuntimeException('Fixture credentials changed.');
} finally {
    if ($temporary !== null) unlink($temporary);
}
echo 'Database contracts: 4 executed, ' . count($failed) . " failed.\n";
foreach ($failed as $test) fwrite(STDERR, 'FAILED: ' . $test . PHP_EOL);
exit($failed === [] ? 0 : 1);
