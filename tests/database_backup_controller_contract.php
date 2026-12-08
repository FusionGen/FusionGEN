<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/database_backups_contract.php';
require __DIR__ . '/../modules/admin/Controllers/DatabaseBackupAdminController.php';

function module_service(string $module, string $name): object { return $GLOBALS['controllerBackupService']; }
function service(string $name): object { return $GLOBALS['controllerBackupSession']; }
function site_url(string $path): string { return 'http://localhost/' . $path; }
function lang(string $key): string { return $key; }
final class BackupRequest extends CodeIgniter\HTTP\IncomingRequest
{
    public array $post = [];
    public function __construct() { $this->setMethod('POST'); }
    public function getPost($index = null, $filter = null, $flags = null) { return $this->post[$index] ?? null; }
}
final class BackupResponse extends CodeIgniter\HTTP\Response
{
    public function __construct() {}
    public function redirect(string $uri, string $method = 'auto', ?int $code = null) { return $this->setStatusCode(302)->setHeader('Location', $uri); }
}
$temporary = sys_get_temp_dir() . '/fusiongen-backup-controller-' . bin2hex(random_bytes(6));
mkdir($temporary, 0700);
$store = new Modules\Admin\Services\DatabaseBackupStore($temporary . '/backups', $temporary);
$catalog = new Modules\Admin\Services\DatabaseBackupCatalog($cms, [], [], static fn (): string => '');
$policies = new Modules\Admin\Services\DatabaseBackupPolicies($store, []);
$GLOBALS['controllerBackupService'] = new Modules\Admin\Services\DatabaseBackupService($catalog, $store, $policies,
    static function (): void { throw new RuntimeException('HTTP must not invoke a dump'); }, str_repeat('c', 32));
$GLOBALS['controllerBackupSession'] = new class { public function setFlashdata($key, $value): void {} };
$controller = new Modules\Admin\Controllers\DatabaseBackupAdminController();
$reflection = new ReflectionClass($controller);
$request = new BackupRequest();
$reflection->getProperty('request')->setValue($controller, $request);
try {
    $reflection->getProperty('response')->setValue($controller, new BackupResponse());
    $request->post = ['policies' => ['foreign' => []]];
    check($controller->save()->getStatusCode() === 422, 'Invalid policy POST not rejected.');
    $id = $catalog->all()[0]['id'];
    $request->post = ['policies' => [$id => ['enabled' => '1', 'interval_minutes' => '15', 'max_keep' => '7']]];
    $reflection->getProperty('response')->setValue($controller, new BackupResponse());
    check($controller->save()->getStatusCode() === 302, 'Valid form POST did not save.');
    check($policies->all($catalog->all())[$id]['max_keep'] === 7, 'Saved policy did not persist.');
    $reflection->getProperty('response')->setValue($controller, new BackupResponse());
    check($controller->queue($id)->getStatusCode() === 302 && is_file($store->path($id . '.request.json')), 'Manual request did not queue.');
    $reflection->getProperty('response')->setValue($controller, new BackupResponse());
    check($controller->queue('../other')->getStatusCode() === 422, 'Invalid queue target accepted.');
    echo "Database backup controller contract passed: validated forms, persistence, queue-only HTTP and target confinement.\n";
} finally {
    foreach (glob($temporary . '/backups/*') ?: [] as $file) if (is_file($file)) unlink($file);
    foreach (glob($temporary . '/backups/.*') ?: [] as $file) if (is_file($file)) unlink($file);
    rmdir($temporary . '/backups'); rmdir($temporary);
}
