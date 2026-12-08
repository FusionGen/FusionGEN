<?php

declare(strict_types=1);

use CodeIgniter\Cache\Handlers\DummyHandler;
use CodeIgniter\Database\MySQLi\Connection;
use CodeIgniter\Database\MySQLi\Result;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Rendering\SmartyRenderer;
use Modules\SideboxStatus\Infrastructure\RealmUptimeReader;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/modules/sidebox_status/Infrastructure/RealmUptimeReader.php';

final class UptimeContractCache extends DummyHandler
{
    public array $values = [];
    public array $ttls = [];
    public bool $fail = false;
    public function __construct() {}
    public function get(string $key): mixed
    {
        if ($this->fail) { throw new RuntimeException('Cache unavailable'); }
        return $this->values[$key] ?? null;
    }
    public function save(string $key, mixed $value, int $ttl = 60): bool
    {
        if ($this->fail) { throw new RuntimeException('Cache unavailable'); }
        $this->values[$key] = $value;
        $this->ttls[$key] = $ttl;
        return true;
    }
}
final class UptimeContractResult extends Result
{
    public function __construct(private readonly ?array $row) {}
    public function getRowArray(int $n = 0) { return $this->row; }
}
final class UptimeContractConnection extends Connection
{
    public array $calls = [];
    public ?array $row = ['uptime' => '3661'];
    public bool $fail = false;
    public function __construct() {}
    public function query(string $sql, $binds = null, bool $setEscapeFlags = true, string $queryClass = '')
    {
        $this->calls[] = ['sql' => $sql, 'binds' => $binds];
        if ($this->fail) { throw new RuntimeException('Database unavailable'); }
        return new UptimeContractResult($this->row);
    }
}

$db = new UptimeContractConnection();
$cache = new UptimeContractCache();
$reader = new RealmUptimeReader($db, $cache);
$realm = new RealmDescriptor(7, 'Realm', 'trinity', 2);
if ($reader->seconds($realm) !== 3661 || $reader->seconds($realm) !== 3661 || count($db->calls) !== 1
    || $db->calls[0]['sql'] !== EmulatorRegistry::for('trinity')->query('sidebox_server_uptime')
    || $db->calls[0]['binds'] !== [7] || array_values($cache->ttls) !== [30]) {
    throw new RuntimeException('Uptime must use mapped SQL, bind the realm ID and cache repeated reads.');
}
$db->row = ['uptime' => 0];
if ($reader->seconds(new RealmDescriptor(8, 'Second', 'azerothcore', 2)) !== 0 || count($db->calls) !== 2) {
    throw new RuntimeException('Uptime cache entries must be isolated by realm and accept zero.');
}
foreach ([null, [], ['uptime' => 'invalid'], ['uptime' => 10]] as $row) {
    $db = new UptimeContractConnection();
    $db->row = $row;
    $cache = new UptimeContractCache();
    $reader = new RealmUptimeReader($db, $cache);
    if ($reader->seconds($realm) !== ($row === ['uptime' => 10] ? 10 : null)) {
        throw new RuntimeException('Missing uptime must remain optional.');
    }
}
$db->fail = true;
$cache->values = [];
if ($reader->seconds($realm) !== null) { throw new RuntimeException('Database errors must not break status rendering.'); }
$db->fail = false;
$cache->fail = true;
if ($reader->seconds($realm) !== 10) { throw new RuntimeException('Cache errors must not prevent reading uptime.'); }
if ($reader->seconds(new RealmDescriptor(9, 'Unsupported', 'unknown', 2)) !== null) {
    throw new RuntimeException('Unsupported emulator uptime must remain optional.');
}

if (!function_exists('lang')) {
    function lang(string $key): string { return $key; }
}
$temporary = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-status-uptime-' . bin2hex(random_bytes(8));
mkdir($temporary, 0700);
define('WRITEPATH', $temporary . DIRECTORY_SEPARATOR);
$renderer = new SmartyRenderer($temporary . '/compiled');
$root = dirname(__DIR__);
$record = ['name' => '<Realm>', 'online' => true, 'count' => 4, 'capacity' => 10, 'hasCapacity' => true,
    'percentage' => 40, 'hasUptime' => true, 'uptimeSeconds' => 3661, 'uptime' => '1h 1m 1s'];
try {
    $viewRoots = ['modules/sidebox_status/Views'];
    foreach (glob($root . '/themes/*/modules/sidebox_status', GLOB_ONLYDIR) ?: [] as $directory) {
        $viewRoots[] = substr($directory, strlen($root) + 1);
    }
    foreach ($viewRoots as $views) {
        foreach ([true, false, null] as $hasUptime) {
            $realmRecord = $record;
            if ($hasUptime === null) { unset($realmRecord['hasUptime']); }
            else { $realmRecord['hasUptime'] = $hasUptime; }
            $html = $renderer->render($root . '/' . $views, 'fragment.tpl', [
                'realms' => [$realmRecord], 'realmlist' => '<realmlist>',
                'themeConfig' => ['home_status' => ['name' => '', 'rate' => '', 'timezone' => 'UTC']],
            ], false);
            if (str_contains($html, 'data-sidebox-status-uptime') !== ($hasUptime === true)
                || !str_contains($html, '&lt;Realm&gt;')) {
                throw new RuntimeException('Uptime must render safely and only when available: ' . $views);
            }
        }
    }
} finally {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isDir()) { rmdir($file->getPathname()); }
        else { unlink($file->getPathname()); }
    }
    rmdir($temporary);
}
echo 'Status uptime contract passed (mapped database, cache isolation, failures and all theme fragments).' . PHP_EOL;
