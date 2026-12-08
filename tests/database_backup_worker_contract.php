<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/database_backup_scheduler_contract.php';
require __DIR__ . '/../modules/admin/Controllers/DatabaseBackupWorkerController.php';
function module_service(string $module, string $name): object { return $GLOBALS['workerScheduler']; }
final class WorkerRequest extends CodeIgniter\HTTP\IncomingRequest
{
    public array $post = [];
    public function __construct(bool $ajax = true, string $site = 'same-origin') {
        $this->setMethod('POST');
        if ($ajax) $this->setHeader('X-Requested-With', 'XMLHttpRequest');
        $this->setHeader('Sec-Fetch-Site', $site);
    }
    public function getPost($index = null, $filter = null, $flags = null) { return $this->post[$index] ?? null; }
}
final class WorkerResponse extends CodeIgniter\HTTP\Response
{
    public function __construct() {}
    public function setJSON($body, bool $unencoded = false) { return $this->setBody(json_encode($body)); }
}
$temp = sys_get_temp_dir() . '/fusiongen-backup-worker-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$store = new Modules\Admin\Services\DatabaseBackupStore($temp . '/backups', $temp);
$jobs->busy = false; $jobs->due = true;
$GLOBALS['workerScheduler'] = new Modules\Admin\Services\DatabaseBackupScheduler($store, static fn () => $jobs, str_repeat('w', 32));
$controller = new Modules\Admin\Controllers\DatabaseBackupWorkerController();
$reflection = new ReflectionClass($controller);
try {
    foreach ([[false, 'same-origin', 404], [true, 'cross-site', 404], [true, 'same-site', 404], [true, 'same-origin', 403]] as [$ajax, $site, $status]) {
        $reflection->getProperty('request')->setValue($controller, new WorkerRequest($ajax, $site));
        $reflection->getProperty('response')->setValue($controller, new WorkerResponse());
        check($controller->run()->getStatusCode() === $status, 'Unauthorized worker request accepted.');
    }
    $request = new WorkerRequest(); $request->post = ['ticket' => ['bad']];
    $reflection->getProperty('request')->setValue($controller, $request);
    $reflection->getProperty('response')->setValue($controller, new WorkerResponse());
    check($controller->run()->getStatusCode() === 403, 'Array ticket accepted.');
    $request->post = ['ticket' => $GLOBALS['workerScheduler']->ticket(), 'target' => 'not-accepted', 'command' => 'not-accepted'];
    $reflection->getProperty('response')->setValue($controller, new WorkerResponse());
    $result = $controller->run();
    check($result->getStatusCode() === 202 && json_decode($result->getBody(), true)['accepted'] === true, 'Valid signed dispatch not acknowledged.');
    check(str_contains($result->getHeaderLine('Cache-Control'), 'no-store'), 'Worker response cacheable.');
    $reflection->getProperty('response')->setValue($controller, new WorkerResponse());
    check($controller->run()->getStatusCode() === 403, 'HTTP replay accepted.');
    $config = file_get_contents(__DIR__ . '/../app/Config/Filters.php');
    check(str_contains($config, "'maintenance/database-backups/run',") && !str_contains($config, "'maintenance/database-backups/*'"), 'Maintenance CSRF exception escaped exact route.');
    $routes = file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
    check(str_contains($routes, "->post('maintenance/database-backups/run'") && str_contains($routes, "->get('maintenance/database-backups/ticket'"), 'Maintenance verbs incorrect.');
    echo "Backup worker transport contract passed: same-origin AJAX, signed authorization, exact CSRF scope, no job parameters, replay protection.\n";
} finally {
    foreach (glob($temp . '/backups/*') ?: [] as $file) if (is_file($file)) unlink($file);
    foreach (glob($temp . '/backups/.*') ?: [] as $file) if (is_file($file)) unlink($file);
    rmdir($temp . '/backups'); rmdir($temp);
}
