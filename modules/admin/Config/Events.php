<?php

declare(strict_types=1);

namespace Modules\Admin\Config;

use CodeIgniter\Events\Events as CodeIgniterEvents;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use FusionGen\Modules\Events\ModuleEventProvider;
use Throwable;

/** Registers native Admin background work without central module wiring. */
final class Events implements ModuleEventProvider
{
    public function register(): void
    {
        CodeIgniterEvents::on('post_system', static function (): void {
            if (is_cli()) return;
            $request = service('request'); $response = service('response');
            if (!$request instanceof IncomingRequest || strtolower($request->getMethod()) !== 'get'
                || $request->isAJAX() || $response->getStatusCode() !== 200
                || !str_contains(strtolower($response->getHeaderLine('Content-Type')), 'text/html')) return;
            try {
                if (config(\Config\Site::class)->maintenanceEnabled || service('updateMaintenanceMode')->isEnabled()) return;
                if (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request')) {
                    $scheduler = module_service('admin', 'databaseBackupScheduler');
                    $ticket = $scheduler->ticket();
                    if ($ticket !== null && $scheduler->claim($ticket)) register_shutdown_function(static fn () => $scheduler->process());
                    return;
                }
                $body = $response->getBody();
                if (!is_string($body) || str_contains($body, 'data-backup-ticket-url')) return;
                $position = strripos($body, '</body>');
                $asset = FCPATH . 'assets/fusiongen/js/database-backups.js';
                if ($position === false || !is_file($asset)) return;
                $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $tag = '<script defer src="' . $escape(base_url('assets/fusiongen/js/database-backups.js') . '?v=' . filemtime($asset))
                    . '" data-backup-ticket-url="' . $escape(site_url('maintenance/database-backups/ticket'))
                    . '" data-backup-run-url="' . $escape(site_url('maintenance/database-backups/run')) . '"></script>';
                $response->setBody(substr_replace($body, $tag, $position, 0));
                $response->removeHeader('Content-Length');
            } catch (Throwable) { log_message('warning', 'Automatic database backup scheduling failed.'); }
        });
        CodeIgniterEvents::on('fusiongen.httpRequest', static function (RequestInterface $request): void {
            if (!$request instanceof IncomingRequest) {
                return;
            }

            try {
                module_service('admin', 'dailyVisitorTracker')->track($request);
            } catch (Throwable $exception) {
                log_message('warning', 'Visitor statistics could not be updated: {message}', [
                    'message' => $exception->getMessage(),
                ]);
            }
        });

        CodeIgniterEvents::on('post_system', static function (): void {
            if (is_cli()) {
                return;
            }

            $request = service('request');
            $response = service('response');
            if (
                !$request instanceof IncomingRequest
                || strtolower($request->getMethod()) !== 'get'
                || $request->isAJAX()
                || str_starts_with(
                    trim(strtolower($request->getUri()->getPath()), '/'),
                    'admin',
                )
                || !str_contains(
                    strtolower($request->getHeaderLine('Accept')),
                    'text/html',
                )
                || $response->getStatusCode() >= 400
            ) {
                return;
            }

            $updateScheduled = false;
            try {
                $updateScheduled = module_service(
                    'admin',
                    'automaticUpdateCheckScheduler',
                )->schedule();
            } catch (Throwable $exception) {
                log_message('warning', 'Automatic update-check scheduling failed: {message}', [
                    'message' => $exception->getMessage(),
                ]);
            }
            // Per-database backups have their own response/background hook above.
        });
    }
}
