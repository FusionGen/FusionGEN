<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Audit\CmsAuditLogger;
use Throwable;

/** Audits protected state-changing requests without storing request payloads. */
final class MutationAuditFilter implements FilterInterface
{
    /** @param list<string>|null $arguments */
    public function before(RequestInterface $request, $arguments = null): void
    {
    }

    /** @param list<string>|null $arguments */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        $method = strtoupper($request->getMethod());
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $module = is_string($arguments[0] ?? null) ? $arguments[0] : 'system';
        $path = trim($request->getUri()->getPath(), '/');
        $statusCode = $response->getStatusCode();
        $status = $statusCode >= 400
            ? CmsAuditLogger::STATUS_FAILED
            : CmsAuditLogger::STATUS_SUCCEED;

        try {
            $principal = service('identity')->current();
            service('cmsAuditLogger')->record(
                $module,
                'http_mutation',
                strtolower($method) . ':' . ($path !== '' ? $path : '/'),
                'Protected state-changing request completed.',
                [
                    'method' => $method,
                    'path' => $path,
                    'status_code' => $statusCode,
                ],
                $status,
                $principal?->accountId ?? 0,
                $request->getIPAddress(),
            );
        } catch (Throwable $exception) {
            log_message('critical', 'CMS audit write failed: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
