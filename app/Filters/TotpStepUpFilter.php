<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authentication\Totp\Totp;
use RuntimeException;

/** Requires a fresh TOTP code on explicitly marked sensitive mutations. */
final class TotpStepUpFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $principal = service('identity')->current();
        if ($principal === null) {
            return service('authenticationRequiredResponder')->respond($request);
        }

        try {
            $secrets = module_service('auth', 'totpSecrets');
            $secret = $secrets->supported()
                ? $secrets->secret($principal->accountId)
                : null;
        } catch (RuntimeException) {
            return $this->failure($request, $arguments);
        }
        if ($secret === null) {
            return null;
        }

        $submitted = $request->getPost('totp_code');
        $code = is_string($submitted)
            ? trim($submitted)
            : trim($request->getHeaderLine('X-FusionGEN-TOTP'));
        if (preg_match('/^[0-9]{6}$/D', $code) === 1 && (new Totp())->verify($secret, $code)) {
            return null;
        }

        return $this->failure($request, $arguments);
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null,
    ) {
        return null;
    }

    private function failure(RequestInterface $request, mixed $arguments): ResponseInterface
    {
        $message = (string) lang('Security.totpStepUpRequired');
        $response = service('response')
            ->setStatusCode(422)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0');
        if ($request->isAJAX()) {
            return $response->setJSON([
                'status' => 'totp_required',
                'errors' => ['totp_code' => $message],
                'csrfHash' => csrf_hash(),
            ]);
        }

        service('session')->setFlashdata('ucp.message', $message);
        $target = is_array($arguments) && is_string($arguments[0] ?? null)
            ? ltrim($arguments[0], '/')
            : 'ucp/security';
        if (preg_match('#^[a-z0-9/_-]+$#', $target) !== 1) {
            $target = 'ucp/security';
        }

        return $response->redirect(site_url($target));
    }
}
