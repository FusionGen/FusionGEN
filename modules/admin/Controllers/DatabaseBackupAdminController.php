<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/** ACP actions only change policies/queues. Dumps are handled by the separate background worker. */
final class DatabaseBackupAdminController extends Controller
{
    public function save(): ResponseInterface
    {
        try {
            $input = $this->request->getPost('policies');
            if (!is_array($input)) throw new \InvalidArgumentException();
            module_service('admin', 'databaseBackups')->save($input);
            service('session')->setFlashdata('admin_operations_message', lang('Admin.databaseBackups.saved'));
            return $this->response->redirect(site_url('admin/backups'));
        } catch (Throwable) {
            return $this->response->setStatusCode(422)->setBody((string) lang('Admin.databaseBackups.invalid'));
        }
    }

    public function queue(string $id): ResponseInterface
    {
        try {
            module_service('admin', 'databaseBackups')->queue($id);
            service('session')->setFlashdata('admin_operations_message', lang('Admin.databaseBackups.queued'));
            return $this->response->redirect(site_url('admin/backups'));
        } catch (Throwable) {
            return $this->response->setStatusCode(422)->setBody((string) lang('Admin.databaseBackups.invalid'));
        }
    }

    public function download(string $id, string $name): ResponseInterface
    {
        try {
            $path = module_service('admin', 'databaseBackups')->download($id, $name);
            return $this->response->download($path, null)->setFileName($name)->setHeader('Cache-Control', 'private, no-store');
        } catch (Throwable) {
            return $this->response->setStatusCode(404)->setBody((string) lang('Admin.databaseBackups.invalid'));
        }
    }
}
