<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/** Public maintenance transport, not an ACP action. Signed single-use tickets replace session CSRF. */
final class DatabaseBackupWorkerController extends Controller
{
    private function allowed(): bool
    {
        $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')->setContentType('application/json');
        return $this->request->isAJAX()
            && !in_array(strtolower($this->request->getHeaderLine('Sec-Fetch-Site')), ['cross-site', 'same-site'], true);
    }

    public function ticket(): ResponseInterface
    {
        if (!$this->allowed()) return $this->response->setStatusCode(404)->setBody('');
        try {
            $ticket = module_service('admin', 'databaseBackupScheduler')->ticket();
            return $ticket === null ? $this->response->setStatusCode(204)->setBody('')
                : $this->response->setJSON(['ticket' => $ticket]);
        } catch (Throwable) {
            return $this->response->setStatusCode(503)->setBody('');
        }
    }

    public function run(): ResponseInterface
    {
        if (!$this->allowed()) return $this->response->setStatusCode(404)->setBody('');
        $ticket = $this->request->getPost('ticket');
        try {
            $scheduler = module_service('admin', 'databaseBackupScheduler');
            if (!is_string($ticket) || !$scheduler->claim($ticket)) return $this->response->setStatusCode(403)->setBody('');
            // Shutdown happens after CI4 sends this tiny acknowledgement. No output is produced by the worker.
            register_shutdown_function(static fn () => $scheduler->process());
            return $this->response->setStatusCode(202)->setJSON(['accepted' => true]);
        } catch (Throwable) {
            return $this->response->setStatusCode(503)->setBody('');
        }
    }
}
