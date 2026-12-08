<?php

declare(strict_types=1);

namespace Modules\Auth\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/** Same-origin browser fallback for hosts without FastCGI response detachment. */
final class MailQueueController extends Controller
{
    public function process(): ResponseInterface
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(404);
        }

        service('mailQueueScheduler')->processNow(3);

        return $this->response
            ->setHeader('Cache-Control', 'no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON(['csrfHash' => csrf_hash()]);
    }
}
