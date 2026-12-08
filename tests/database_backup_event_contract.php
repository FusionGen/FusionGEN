<?php
declare(strict_types=1);

namespace CodeIgniter\Events {
    final class Events {
        public static array $handlers = [];
        public static function on(string $event, callable $callback): void { self::$handlers[$event][] = $callback; }
    }
}
namespace Modules\Admin\Config {
    function function_exists(string $name): bool {
        if ($name === 'fastcgi_finish_request') return ($GLOBALS['eventDetach'] ?? '') === 'fpm';
        if ($name === 'litespeed_finish_request') return ($GLOBALS['eventDetach'] ?? '') === 'litespeed';
        return \function_exists($name);
    }
    function register_shutdown_function(callable $callback): void { $GLOBALS['eventShutdown'][] = $callback; }
}
namespace {
    require __DIR__ . '/../vendor/autoload.php';
    require __DIR__ . '/../app/FusionGen/Modules/Events/ModuleEventProvider.php';
    require __DIR__ . '/../modules/admin/Config/Events.php';
    define('FCPATH', dirname(__DIR__) . '/public/');
    function is_cli(): bool { return $GLOBALS['eventCli']; }
    function config(string $class): object { return (object) ['maintenanceEnabled' => $GLOBALS['eventMaintenance']]; }
    function service(string $name): object { return $GLOBALS['eventServices'][$name]; }
    function site_url(string $path): string { return 'http://localhost/sub/index.php/' . $path; }
    function base_url(string $path): string { return 'http://localhost/sub/' . $path; }
    function module_service(string $module, string $name): object {
        if (($GLOBALS['eventDetach'] ?? '') === '') throw new RuntimeException('XAMPP HTML hook must not execute database jobs.');
        return $GLOBALS['eventScheduler'];
    }
    function log_message(string $level, string $message): void { throw new RuntimeException($message); }
    final class EventRequest extends \CodeIgniter\HTTP\IncomingRequest {
        public function __construct(string $method, bool $ajax) {
            $this->setMethod($method);
            if ($ajax) $this->setHeader('X-Requested-With', 'XMLHttpRequest');
        }
    }
    final class EventResponse extends \CodeIgniter\HTTP\Response { public function __construct() {} }
    (new \Modules\Admin\Config\Events())->register();
    $hook = \CodeIgniter\Events\Events::$handlers['post_system'][0];
    foreach ([['GET', 200, 'text/html', false, false, false, true], ['GET', 302, 'text/html', false, false, false, false],
        ['GET', 200, 'application/json', false, false, false, false], ['POST', 200, 'text/html', false, false, false, false],
        ['GET', 200, 'text/html', true, false, false, false], ['GET', 200, 'text/html', false, true, false, false],
        ['GET', 200, 'text/html', false, false, true, false]] as [$method, $status, $type, $ajax, $maintenance, $cli, $expected]) {
        $GLOBALS['eventCli'] = $cli; $GLOBALS['eventMaintenance'] = $maintenance;
        $response = (new EventResponse())->setStatusCode($status)->setHeader('Content-Type', $type)
            ->setHeader('Content-Length', '20')->setBody('<html><body>Fixture</body></html>');
        $GLOBALS['eventServices'] = ['request' => new EventRequest($method, $ajax), 'response' => $response,
            'updateMaintenanceMode' => new class { public function isEnabled(): bool { return false; } }];
        $hook();
        if (str_contains($response->getBody(), 'data-backup-ticket-url') !== $expected) throw new RuntimeException('Background script eligibility incorrect.');
        if ($expected) {
            $hook();
            if (substr_count($response->getBody(), 'data-backup-ticket-url') !== 1
                || !str_contains($response->getBody(), 'http://localhost/sub/assets/fusiongen/js/database-backups.js?v=')
                || $response->hasHeader('Content-Length')) throw new RuntimeException('Unsafe/duplicate script or stale content length.');
        }
    }
    foreach (['fpm', 'litespeed'] as $detach) {
        $GLOBALS['eventDetach'] = $detach; $GLOBALS['eventCli'] = false; $GLOBALS['eventMaintenance'] = false;
        $GLOBALS['eventShutdown'] = []; $GLOBALS['eventResponseSent'] = false;
        $GLOBALS['eventServices']['request'] = new EventRequest('GET', false);
        $response = (new EventResponse())->setStatusCode(200)->setHeader('Content-Type', 'text/html')->setBody('<html><body>Fixture</body></html>');
        $GLOBALS['eventServices']['response'] = $response;
        $GLOBALS['eventScheduler'] = new class {
            public int $processed = 0;
            public function ticket(): string { return 'fixture'; }
            public function claim(string $ticket): bool { return $ticket === 'fixture'; }
            public function process(): void {
                if (!$GLOBALS['eventResponseSent']) throw new RuntimeException('Worker ran before response.');
                $this->processed++;
            }
        };
        $hook();
        if (count($GLOBALS['eventShutdown']) !== 1 || $GLOBALS['eventScheduler']->processed !== 0
            || str_contains($response->getBody(), 'data-backup-ticket-url')) throw new RuntimeException('Detached scheduling failed.');
        $GLOBALS['eventResponseSent'] = true;
        $GLOBALS['eventShutdown'][0]();
        if ($GLOBALS['eventScheduler']->processed !== 1) throw new RuntimeException('Detached worker missing.');
    }
    echo "Backup response hook contract passed: all themes, external CSP-safe script, subdirectory install, no duplicate/JSON/AJAX/CLI/maintenance injection.\n";
}
