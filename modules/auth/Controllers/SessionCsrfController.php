<?php

declare(strict_types=1);

namespace Modules\Auth\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/** Read-only, same-origin preflight; never rotates a token or changes authentication. */
final class SessionCsrfController extends Controller
{
    public function token(): ResponseInterface
    {
        $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache')->setHeader('Vary', 'Cookie')
            ->setHeader('X-Content-Type-Options', 'nosniff');
        if (!$this->request->isAJAX()
            || strtolower($this->request->getHeaderLine('Sec-Fetch-Site')) === 'cross-site') {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'forbidden']);
        }

        return $this->response->setJSON(['csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }
}
