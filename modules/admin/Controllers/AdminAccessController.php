<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\AdminSecurity;
use FusionGen\Administration\AdminPinRateLimiter;
use FusionGen\Administration\AdminPinService;
use FusionGen\Audit\AccountActivityEvent;
use FusionGen\Authentication\AuthenticationPasswordPolicy;
use FusionGen\Authentication\CredentialVerifier;
use FusionGen\Authentication\Totp\EmulatorTotpSecrets;
use FusionGen\Authentication\Totp\Totp;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Modules\Admin\Services\AdminAccessPageRenderer;
use Psr\Log\LoggerInterface;
use Throwable;

final class AdminAccessController extends Controller
{
    private IdentityService $identity;
    private CredentialVerifier $credentials;
    private AdminPinService $pins;
    private AdminPinRateLimiter $limiter;
    private AdminAccessPageRenderer $renderer;
    private AdminSecurity $configuration;
    private AuthenticationPasswordPolicy $passwordPolicy;
    private EmulatorTotpSecrets $totpSecrets;
    private Totp $totp;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Referrer-Policy', 'no-referrer');
        $this->identity = service('identity');
        $this->credentials = service('credentialVerifier');
        $this->pins = service('adminPinService');
        $this->limiter = service('adminPinRateLimiter');
        $this->renderer = module_service('admin', 'accessPageRenderer');
        $this->configuration = config(AdminSecurity::class);
        $this->passwordPolicy = service('authenticationPasswordPolicy');
        $this->totpSecrets = module_service('auth', 'totpSecrets');
        $this->totp = new Totp();
    }

    public function index(): ResponseInterface|string
    {
        $context = $this->context();
        if ($context === null) {
            return $this->notFound();
        }

        $errors = service('session')->getFlashdata('fusiongen.admin_access_csrf_expired') === true
            ? ['csrf' => (string) lang('Admin.adminPinCsrfExpired')]
            : [];

        return $this->render($this->pins->isConfigured($context['principal']), $errors);
    }

    /** Read-only, authenticated preflight. Does not rotate CSRF or grant ACP access. */
    public function token(): ResponseInterface
    {
        $context = $this->context();
        if ($context === null) {
            return $this->expired();
        }

        return $this->response->setJSON([
            'status' => 'success',
            'accountId' => $context['principal']->accountId,
            'configured' => $this->pins->isConfigured($context['principal']),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function submit(): ResponseInterface|string
    {
        $context = $this->context();
        if ($context === null) {
            return $this->request->isAJAX() ? $this->expired() : $this->notFound();
        }
        $principal = $context['principal'];
        $configured = $this->pins->isConfigured($principal);
        $input = [
            'pin' => trim((string) $this->request->getPost('pin')),
            'pin_confirm' => trim((string) $this->request->getPost('pin_confirm')),
            'current_password' => (string) $this->request->getPost('current_password'),
            'code' => trim((string) $this->request->getPost('code')),
        ];
        $rules = [
            'pin' => 'required|regex_match[/^[0-9]{'
                . $this->configuration->minimumPinLength . ','
                . $this->configuration->maximumPinLength . '}$/D]',
        ];
        if (!$configured) {
            $rules['pin_confirm'] = 'required|matches[pin]';
            $rules['current_password'] = 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength() . ']';
            $rules['code'] = 'permit_empty|regex_match[/^[0-9]{6}$/D]';
        }
        if (!$this->validateData($input, $rules, $this->validationMessages())) {
            return $this->failure(422, $configured, $this->validator->getErrors());
        }

        $realmId = $this->pins->realmId();
        $ip = $this->request->getIPAddress();
        $blocked = $this->limiter->secondsBlocked($realmId, $principal->accountId, $ip);
        if ($blocked > 0) {
            $this->response->setHeader('Retry-After', (string) $blocked);

            return $this->failure(429, $configured, [
                'pin' => (string) lang('Admin.adminPinTooManyAttempts'),
            ]);
        }

        $valid = $configured
            ? $this->pins->verifyAndUnlock($principal, $input['pin'])
            : $this->passwordMatches(
                $principal->accountId,
                $principal->username,
                $input['current_password'],
            ) && $this->totpMatches($principal->accountId, $input['code']);
        if (!$valid) {
            $this->limiter->recordFailure($realmId, $principal->accountId, $ip);
            if ($this->limiter->secondsBlocked($realmId, $principal->accountId, $ip) > 0) {
                $this->notifySecurityChange(
                    'fusiongen.account.suspiciousAdminPinAttempts',
                    $principal,
                    $ip,
                );
            }

            return $this->failure(422, $configured, [
                'pin' => (string) lang('Admin.adminPinVerificationFailed'),
            ]);
        }
        if (!$configured) {
            $this->pins->configureAndUnlock($principal, $input['pin']);
            service('accountActivityLogger')->record(
                $principal->accountId,
                AccountActivityEvent::AdminPinCreated,
                $ip,
            );
            $this->notifySecurityChange(
                'fusiongen.account.adminPinCreated',
                $principal,
                $ip,
            );
        }

        $this->limiter->clear($realmId, $principal->accountId, $ip);
        service('cmsAuditLogger')->record(
            'admin',
            'security',
            $configured ? 'admin_pin_verified' : 'admin_pin_created',
            $configured ? 'ACP PIN verified.' : 'ACP PIN created.',
            [],
            userId: $principal->accountId,
            ip: $ip,
        );
        service('adminAccessSession')->clearPending();

        return $this->success($context['return_path']);
    }

    /** @return array{principal: \FusionGen\Identity\Principal, return_path: string}|null */
    private function context(): ?array
    {
        $principal = $this->identity->current();
        $pending = service('adminAccessSession')->pending();
        if ($principal === null || $pending === null) {
            return null;
        }
        try {
            $permission = Permission::fromString($pending['permission']);
        } catch (\InvalidArgumentException) {
            return null;
        }
        if (!service('authorization')->isGranted($permission)) {
            return null;
        }

        return [
            'principal' => $principal,
            'return_path' => $pending['return_path'],
        ];
    }

    /** @param array<string, string> $errors */
    private function failure(
        int $status,
        bool $configured,
        array $errors,
    ): ResponseInterface|string {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'status' => 'error',
                'errors' => $errors,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response
            ->setStatusCode($status)
            ->setBody($this->render($configured, $errors));
    }

    private function success(string $returnPath): ResponseInterface
    {
        $redirect = site_url(ltrim($returnPath, '/'));
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => 'success',
                'redirect' => $redirect,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response->redirect($redirect);
    }

    private function expired(): ResponseInterface
    {
        return $this->response->setStatusCode(409)->setJSON([
            'status' => 'admin_access_expired',
            'message' => (string) lang('Admin.adminPinSessionExpired'),
            'redirect' => site_url('admin'),
        ]);
    }

    /** @param array<string, string> $errors */
    private function render(bool $configured, array $errors = []): string
    {
        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            [
                'configured' => $configured,
                'submitUrl' => site_url('admin/access'),
                'tokenUrl' => site_url('admin/access/token'),
                'restartUrl' => site_url('admin'),
                'accountId' => $this->identity->current()?->accountId,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'pinMinimumLength' => $this->configuration->minimumPinLength,
                'pinMaximumLength' => $this->configuration->maximumPinLength,
                'passwordMaximumLength' => $this->passwordPolicy->maximumLength(),
                'text' => $this->text(),
            ],
            (string) lang('Admin.adminPinTitle'),
            $this->request->getLocale(),
        );
    }

    private function notFound(): ResponseInterface
    {
        return $this->response->setStatusCode(404)->setBody(
            service('errorPageRenderer')->render(
                404,
                (string) lang('Error.404Title'),
                (string) lang('Error.404Title'),
                (string) lang('Error.404Long'),
                site_url('/'),
                (string) lang('Error.buttonHome'),
                $this->request->getLocale(),
            ),
        );
    }

    private function passwordMatches(int $accountId, string $username, string $password): bool
    {
        $verified = $this->credentials->verify($username, $password);

        return $verified !== null && $verified->accountId === $accountId;
    }

    /** @return array<string, array<string, string>> */
    private function validationMessages(): array
    {
        return [
            'pin' => [
                'required' => (string) lang('Admin.adminPinInvalid'),
                'regex_match' => (string) lang('Admin.adminPinInvalid'),
            ],
            'pin_confirm' => [
                'required' => (string) lang('Admin.adminPinMismatch'),
                'matches' => (string) lang('Admin.adminPinMismatch'),
            ],
            'current_password' => [
                'required' => (string) lang('Admin.adminPinVerificationFailed'),
                'min_length' => (string) lang('Admin.adminPinVerificationFailed'),
                'max_length' => (string) lang('Admin.adminPinVerificationFailed'),
            ],
            'code' => [
                'regex_match' => (string) lang('Admin.adminPinVerificationFailed'),
            ],
        ];
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'adminPinHeading',
            'adminPinChallengeDescription',
            'adminPinSetupDescription',
            'adminPin',
            'adminPinConfirm',
            'currentPassword',
            'totpCode',
            'adminPinUnlock',
            'adminPinCreate',
            'adminPinRequestFailed',
            'adminPinSessionExpired',
            'viewWebsite',
        ];

        return array_combine($keys, array_map(
            static fn (string $key): string => (string) lang('Admin.' . $key),
            $keys,
        ));
    }

    private function totpMatches(int $accountId, string $code): bool
    {
        try {
            $secret = $this->totpSecrets->supported()
                ? $this->totpSecrets->secret($accountId)
                : null;
        } catch (\RuntimeException) {
            return false;
        }

        return $secret === null || $this->totp->verify($secret, $code);
    }

    private function notifySecurityChange(
        string $eventName,
        Principal $principal,
        string $ipAddress,
    ): void {
        try {
            Events::trigger(
                $eventName,
                $principal,
                $ipAddress,
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'ACP security notification event failed: {message}',
                ['message' => $exception->getMessage()],
            );
        }
    }
}
