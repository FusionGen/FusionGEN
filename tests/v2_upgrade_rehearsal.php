<?php

declare(strict_types=1);

// Explicit opt-in; all writes are restricted to uniquely named local fixture databases.
$options = getopt('', ['local-copy', 'connections:', 'dump:', 'source-db:', 'keep-copy']);
if (PHP_SAPI !== 'cli' || !isset($options['connections']) || !array_key_exists('local-copy', $options)) exit(2);
require __DIR__ . '/../vendor/autoload.php';
define('ENVIRONMENT', 'development'); define('FCPATH', dirname(__DIR__) . '/public/');
require __DIR__ . '/../app/Config/Paths.php'; $paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php'; CodeIgniter\Boot::bootConsole($paths);
$configurationPath = realpath($options['connections']);
if ($configurationPath === false) throw new RuntimeException('An explicit connections.php is required.');
$configurationHash = hash_file('sha256', $configurationPath);
$cfg = FusionGen\Configuration\EncryptedConnectionConfiguration::read($configurationPath);
if (!in_array($cfg['default']['hostname'], ['localhost', '127.0.0.1', '::1'], true)) throw new RuntimeException('Local server required.');
$private = sys_get_temp_dir() . '/fg-v2-rehearsal-' . bin2hex(random_bytes(6));
mkdir($private, 0700);
$connection = $cfg['default'];
$control = FusionGen\Installation\V2UpgradeJob::connect($connection, true);
$created = [];
$sourceName = $options['source-db'] ?? ('fg_v2_test_source_' . bin2hex(random_bytes(6)));
$targetName = 'fg_v2_test_target_' . bin2hex(random_bytes(6));
foreach ([$sourceName, $targetName] as $name) {
    if (!preg_match('/^fg_v2_test_(source|target)_[a-f0-9]{8,24}$/D', $name)) throw new RuntimeException('Invalid fixture database name.');
}
try {
    if (!isset($options['source-db'])) {
        $dump = realpath($options['dump'] ?? '');
        if ($dump === false || !str_ends_with($dump, '.gz')) throw new RuntimeException('A private .sql.gz export is required.');
        $control->query('CREATE DATABASE `' . $sourceName . '` CHARACTER SET utf8mb4'); $created[] = $sourceName;
        $quote = static fn ($value) => '"' . str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], (string) $value) . '"';
        $ini = $private.'/client.cnf';
        file_put_contents($ini, "[client]\nhost=".$quote($connection['hostname'])."\nuser=".$quote($connection['username'])
            ."\npassword=".$quote($connection['password'])."\nport=".(int)$connection['port']);
        @chmod($ini, 0600);
        try {
            $binary = dirname(PHP_BINARY,2).'/mysql/bin/mysql.exe';
            if (!is_file($binary)) throw new RuntimeException('This rehearsal requires the XAMPP MySQL client.');
            $proc = proc_open([$binary, '--defaults-extra-file='.$ini, '--binary-mode', $sourceName],
                [0=>['pipe','r'],1=>['file',$private.'/import.out','w'],2=>['file',$private.'/import.err','w']], $pipes);
            $gzip = gzopen($dump,'rb');
            // MariaDB 11's client sandbox header is unsupported by older XAMPP clients.
            $header = gzgets($gzip);
            if (!str_contains($header, 'enable the sandbox mode')) fwrite($pipes[0], $header);
            while (!gzeof($gzip)) {
                $chunk = gzread($gzip,65536); $offset = 0;
                while ($offset < strlen($chunk)) {
                    $written = fwrite($pipes[0],substr($chunk,$offset));
                    if ($written === false || $written === 0) throw new RuntimeException('Local import failed.');
                    $offset += $written;
                }
            }
            gzclose($gzip); fclose($pipes[0]);
            if (proc_close($proc) !== 0) throw new RuntimeException('Local import failed; inspect private stderr.');
        } finally { unlink($ini); }
    }
    $control->query('CREATE DATABASE `' . $targetName . '` CHARACTER SET utf8mb4'); $created[] = $targetName;
    $jobs = new FusionGen\Installation\V2UpgradeJob($private.'/jobs');
    $id = $jobs->start(array_replace($connection,['database'=>$sourceName]), array_replace($connection,['database'=>$targetName]), $cfg['account']);
    $lastPhase = ''; $started = microtime(true);
    do {
        $report = $jobs->advance($id);
        if ($report['phase'] !== $lastPhase) {
            echo $report['phase'].' tables='.$report['total'].' copied_rows='.$report['rows']."\n";
            $lastPhase = $report['phase'];
        }
        if ($report['phase'] === 'failed') throw new RuntimeException('Stopped safely: '.$report['error']);
    } while ($report['phase'] !== 'ready');
    $jobs->activate($id, new FusionGen\Installation\ConnectionConfigurationWriter($private.'/test-connections.php'));
    if (hash_file('sha256',$configurationPath) !== $configurationHash) throw new RuntimeException('Running configuration changed.');
    echo 'Upgrade rehearsal passed in '.round(microtime(true)-$started,1)."s; private configuration only.\n";
} finally {
    if (!array_key_exists('keep-copy',$options)) foreach ($created as $name) $control->query('DROP DATABASE `'.$name.'`');
    echo 'Private test artifacts: '.$private."\n";
}
