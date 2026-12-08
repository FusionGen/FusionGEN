<?php

declare(strict_types=1);

// Every test runs in its own process: constants, stubs and CI services cannot leak.
$root = dirname(__DIR__);
// Match Windows short TEMP aliases to realpath before child fixtures start.
if (PHP_OS_FAMILY === 'Windows' && ($temporaryRoot = realpath(sys_get_temp_dir())) !== false) {
    putenv('TEMP=' . $temporaryRoot);
    putenv('TMP=' . $temporaryRoot);
}
$integration = ['v2_upgrade_contract.php', 'registration_battlenet_contract.php',
    'database_backups_native_contract.php', 'database_installation_contract.php'];
$failed = [];
$count = 0;
foreach (glob($root . '/tests/*_contract.php') ?: [] as $test) {
    if (in_array(basename($test), $integration, true)) {
        continue;
    }
    $count++;
    ob_start();
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($test) . ' 2>&1', $status);
    $output = ob_get_clean();
    echo $output;
    if ($status !== 0 || preg_match('/(?:PHP )?(?:Fatal error|Warning|Parse error|Deprecated):|^Backtrace:/m', $output)) {
        $failed[] = basename($test);
    }
}
foreach (glob($root . '/tests/*_contract.js') ?: [] as $test) {
    $count++;
    passthru('node ' . escapeshellarg($test), $status);
    if ($status !== 0) {
        $failed[] = basename($test);
    }
}
echo sprintf("Contracts: %d executed, %d failed.\n", $count, count($failed));
foreach ($failed as $test) {
    fwrite(STDERR, 'FAILED: ' . $test . PHP_EOL);
}
exit($failed === [] ? 0 : 1);
