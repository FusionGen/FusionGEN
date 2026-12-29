<?php

namespace Modules\Ucp\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Encryption\EncrypterInterface;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\AdminSecurity;
use FusionGen\Audit\AccountActivityEvent;
use FusionGen\Audit\AccountActivityLogger;
use FusionGen\Administration\AdminPinRateLimiter;
use FusionGen\Administration\AdminPinService;
use FusionGen\Authentication\AccountSessionGuard;
use FusionGen\Authentication\AuthenticationPasswordPolicy;
use FusionGen\Authentication\CredentialVerifier;
use FusionGen\Authentication\LoginRateLimiter;
use FusionGen\Authentication\Totp\EmulatorTotpSecrets;
use FusionGen\Authentication\Totp\Totp;
use FusionGen\Authentication\Totp\TotpEnrollmentSession;
use FusionGen\Authentication\Totp\TotpRecoveryCodes;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Modules\Ucp\Infrastructure\TotpQrCode;
use Modules\Ucp\Services\UcpPageRenderer;
use Modules\Ucp\Services\AccountSessionManager;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

final class SecurityController extends Controller
{
    private const RECOVERY_CODE_FLASH_KEY = 'ucp.totp_recovery_codes';
    private const RECOVERY_CODE_FLASH_PREFIX = 'fgrc:v1:';

    private IdentityService $identity;
    private CredentialVerifier $credentials;
    private LoginRateLimiter $limiter;
    private EmulatorTotpSecrets $secrets;
    private TotpEnrollmentSession $enrollment;
    private Totp $totp;
    private UcpPageRenderer $pages;
    private AccountSessionGuard $sessionGuard;
    private AccountSessionManager $deviceSessions;
    private AuthenticationPasswordPolicy $passwordPolicy;
    private AdminPinService $adminPins;
    private AdminPinRateLimiter $adminPinLimiter;
    private AdminSecurity $adminSecurity;
    private TotpQrCode $totpQrCode;
    private AccountActivityLogger $activity;
    private TotpRecoveryCodes $recoveryCodes;
    private EncrypterInterface $encrypter;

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
        $this->limiter = service('loginRateLimiter');
        $this->secrets = module_service('auth', 'totpSecrets');
        $this->enrollment = module_service('auth', 'totpEnrollment');
        $this->totp = new Totp();
        $this->pages = module_service('ucp', 'pages');
        $this->sessionGuard = service('accountSessionGuard');
        $this->deviceSessions = module_service('ucp', 'accountSessions');
        $this->passwordPolicy = service('authenticationPasswordPolicy');
        $this->adminPins = service('adminPinService');
        $this->adminPinLimiter = service('adminPinRateLimiter');
        $this->adminSecurity = config(AdminSecurity::class);
        $this->totpQrCode = module_service('ucp', 'totpQrCode');
        $this->activity = service('accountActivityLogger');
        $this->recoveryCodes = module_service('auth', 'totpRecoveryCodes');
        $this->encrypter = service('encrypter');
    }

    public function index(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }

        try {
            $supported = $this->secrets->supported();
            $enabled = $supported
                && $this->secrets->secret($principal->accountId) !== null;
        } catch (RuntimeException) {
            $supported = false;
            $enabled = false;
        }
        $secret = $supported && !$enabled
            ? $this->enrollment->begin($principal->accountId)
            : null;
        $realmId = $this->sessionGuard->realmId();
        $deviceSessions = array_map(
            static fn (array $session): array => $session + [
                'revokeUrl' => site_url(
                    'ucp/security/sessions/' . $session['hash'] . '/revoke',
                ),
            ],
            $this->deviceSessions->all($realmId, $principal->accountId),
        );
        $remainingRecoveryCodes = $enabled
            ? $this->recoveryCodes->remaining($principal->accountId)
            : null;

        return $this->pages->render(
            'security.tpl',
            (string) lang('Ucp.security'),
            'security',
            $this->request->getLocale(),
            [
                'supported' => $supported,
                'enabled' => $enabled,
                'manualKey' => $secret === null
                    ? ''
                    : $this->enrollment->manualKey($secret),
                'otpauthUri' => $secret === null
                    ? ''
                    : $this->enrollment->uri($principal->username, $secret),
                'totpQrCodeUrl' => $secret === null
                    ? ''
                    : site_url('ucp/security/totp-qr'),
                'enableUrl' => site_url('ucp/security/enable'),
                'disableUrl' => site_url('ucp/security/disable'),
                'regenerateRecoveryCodesUrl' => site_url(
                    'ucp/security/recovery-codes/regenerate',
                ),
                'remainingRecoveryCodes' => $remainingRecoveryCodes,
                'remainingRecoveryCodesText' => $remainingRecoveryCodes === null
                    ? ''
                    : sprintf(
                        (string) lang('Ucp.recoveryCodesRemaining'),
                        $remainingRecoveryCodes,
                    ),
                'hasAdminPin' => $this->adminPins->isConfigured($principal),
                'adminPinChangeUrl' => site_url('ucp/security/admin-pin'),
                'adminPinResetUrl' => site_url('ucp/security/admin-pin/reset'),
                'emailOptions' => $this->emailOptions($realmId, $principal->accountId),
                'emailSettingsUrl' => site_url('ucp/security/emails'),
                'deviceSessions' => $deviceSessions,
                'sessionRegistryAvailable' => $this->deviceSessions->available(),
                'revokeOtherSessionsUrl' => site_url(
                    'ucp/security/sessions/revoke-others',
                ),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'passwordMaximumLength' => $this->passwordPolicy
                    ->maximumLength(),
                'adminPinMinimumLength' => $this->adminSecurity
                    ->minimumPinLength,
                'adminPinMaximumLength' => $this->adminSecurity
                    ->maximumPinLength,
                'message' => (string) service('session')->getFlashdata(
                    'ucp.message',
                ),
                'text' => $this->text(),
            ],
            'js/security.js',
        );
    }

    /** @return list<array{key: string, label: string, checked: bool}> */
    private function emailOptions(int $realmId, int $accountId): array
    {
        $preferences = module_service('ucp', 'securityEmailPreferences');
        $events = $preferences->availableEvents();
        if ($events === []) {
            return [];
        }
        try {
            $disabled = $preferences->disabled($realmId, $accountId);
        } catch (Throwable) {
            log_message('warning', 'Cannot load account security email preferences.');

            return [];
        }

        $options = [];
        foreach ($events as $event) {
            $options[] = [
                'key' => $event->value,
                'label' => (string) lang('SecurityNotification.' . $event->subjectKey()),
                'checked' => !in_array($event->value, $disabled, true),
            ];
        }

        return $options;
    }

    public function saveEmails(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }
        if (!$this->allowedAttempt()) {
            return $this->blocked();
        }

        $password = $this->request->getPost('current_password');
        if (
            !is_string($password)
            || $password === ''
            || strlen($password) > $this->passwordPolicy->maximumLength()
            || !$this->passwordMatches($principal->accountId, $principal->username, $password)
        ) {
            $this->limiter->recordFailure($this->request->getIPAddress());
            if (!$this->allowedAttempt()) {
                $this->notifySecurityChange('fusiongen.auth.suspiciousPasswordAttempts', $principal);
            }

            return $this->result(422, ['security' => (string) lang('Ucp.invalidPassword')]);
        }

        $values = $this->request->getPost('emails');
        try {
            module_service('ucp', 'securityEmailPreferences')->save(
                $this->sessionGuard->realmId(),
                $principal->accountId,
                is_array($values) ? $values : [],
            );
        } catch (\InvalidArgumentException) {
            return $this->result(422, ['security' => (string) lang('Ucp.emailSettingsChanged')]);
        } catch (Throwable) {
            log_message('error', 'Could not save account security email preferences.');

            return $this->result(503, ['security' => (string) lang('Ucp.unavailable')]);
        }
        $this->limiter->clear($this->request->getIPAddress());
        service('session')->setFlashdata('ucp.message', (string) lang('Ucp.emailSettingsSaved'));

        return $this->result(200, []);
    }

    public function totpQrCode(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }

        $secret = $this->enrollment->secret($principal->accountId);
        if ($secret === null) {
            return $this->response->setStatusCode(404);
        }

        try {
            $svg = $this->totpQrCode->render(
                $this->enrollment->uri($principal->username, $secret),
            );
        } catch (Throwable) {
            log_message('error', 'TOTP QR code generation failed.');

            return $this->response->setStatusCode(503);
        }

        return $this->response
            ->setHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->setHeader('Content-Disposition', 'inline; filename="totp-setup.svg"')
            ->setHeader(
                'Content-Security-Policy',
                "default-src 'none'; style-src 'none'; sandbox",
            )
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->setBody($svg);
    }

    public function enable(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }
        $input = $this->input();
        if (!$this->valid($input)) {
            return $this->result(422, $this->validator->getErrors());
        }
        if (!$this->allowedAttempt()) {
            return $this->blocked();
        }

        $secret = $this->enrollment->secret($principal->accountId);
        if (
            $secret === null
            || !$this->passwordMatches(
                $principal->accountId,
                $principal->username,
                $input['current_password'],
            )
            || !$this->totp->verify($secret, $input['code'])
        ) {
            return $this->failed($principal);
        }
        if (!$this->secrets->save($principal->accountId, $secret)) {
            return $this->result(503, [
                'security' => (string) lang('Ucp.unavailable'),
            ]);
        }
        $recoveryCodes = $this->recoveryCodes->generateAndReplace(
            $principal->accountId,
        );
        if ($recoveryCodes === null) {
            $this->secrets->remove($principal->accountId);

            return $this->result(503, [
                'security' => (string) lang('Ucp.unavailable'),
            ]);
        }
        if (!$this->storeRecoveryCodes($recoveryCodes)) {
            $this->recoveryCodes->remove($principal->accountId);
            $this->secrets->remove($principal->accountId);

            return $this->result(503, [
                'security' => (string) lang('Ucp.unavailable'),
            ]);
        }
        if (!$this->rotateSessions($principal)) {
            service('session')->remove(self::RECOVERY_CODE_FLASH_KEY);
            $this->recoveryCodes->remove($principal->accountId);
            $this->secrets->remove($principal->accountId);

            return $this->result(503, [
                'security' => (string) lang('Ucp.unavailable'),
            ], 'login');
        }

        $this->enrollment->clear();
        $this->limiter->clear($this->request->getIPAddress());
        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::TotpEnabled,
            $this->request->getIPAddress(),
        );
        $this->notifySecurityChange('fusiongen.account.totpEnabled', $principal);
        service('session')->setFlashdata(
            'ucp.message',
            (string) lang('Ucp.totpEnabled'),
        );
        return $this->result(200, [], 'ucp/security/recovery-codes');
    }

    public function recoveryCodes(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }

        $codes = $this->takeRecoveryCodes();
        if ($codes === null) {
            return $this->response->redirect(site_url('ucp/security'));
        }

        return $this->pages->render(
            'recovery_codes.tpl',
            (string) lang('Ucp.recoveryCodesHeading'),
            'security',
            $this->request->getLocale(),
            [
                'codes' => array_values($codes),
                'securityUrl' => site_url('ucp/security'),
                'message' => (string) service('session')->getFlashdata(
                    'ucp.message',
                ),
                'text' => $this->text(),
            ],
            'js/recovery-codes.js',
        );
    }

    public function regenerateRecoveryCodes(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }
        $input = $this->input();
        if (!$this->valid($input)) {
            return $this->result(422, $this->validator->getErrors());
        }
        if (!$this->allowedAttempt()) {
            return $this->blocked();
        }

        try {
            $secret = $this->secrets->secret($principal->accountId);
        } catch (RuntimeException) {
            $secret = null;
        }
        if (
            $secret === null
            || !$this->passwordMatches(
                $principal->accountId,
                $principal->username,
                $input['current_password'],
            )
            || !$this->totp->verify($secret, $input['code'])
        ) {
            return $this->failed($principal);
        }

        $codes = $this->recoveryCodes->generateAndReplace($principal->accountId);
        if ($codes === null) {
            return $this->result(503, [
                'security' => (string) lang('Ucp.unavailable'),
            ]);
        }
        if (!$this->storeRecoveryCodes($codes)) {
            $this->recoveryCodes->remove($principal->accountId);

            return $this->result(503, [
                'security' => (string) lang('Ucp.unavailable'),
            ]);
        }

        $this->limiter->clear($this->request->getIPAddress());
        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::TotpRecoveryCodesRegenerated,
            $this->request->getIPAddress(),
        );
        $this->notifySecurityChange(
            'fusiongen.account.totpRecoveryCodesRegenerated',
            $principal,
        );
        service('session')->setFlashdata(
            'ucp.message',
            (string) lang('Ucp.recoveryCodesRegenerated'),
        );
        return $this->result(200, [], 'ucp/security/recovery-codes');
    }

    public function disable(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }
        $input = $this->input();
        if (!$this->valid($input)) {
            return $this->result(422, $this->validator->getErrors());
        }
        if (!$this->allowedAttempt()) {
            return $this->blocked();
        }

        try {
            $secret = $this->secrets->secret($principal->accountId);
        } catch (RuntimeException) {
            $secret = null;
        }
        if (
            $secret === null
            || !$this->passwordMatches(
                $principal->accountId,
                $principal->username,
                $input['current_password'],
            )
            || !$this->totp->verify($secret, $input['code'])
        ) {
            return $this->failed($principal);
        }
        if (!$this->invalidateSessions($principal->accountId)) {
            return $this->result(503, [
                'security' => (string) lang('Ucp.unavailable'),
            ]);
        }
        if (!$this->secrets->remove($principal->accountId)) {
            return $this->result(503, [
                'security' => (string) lang('Ucp.unavailable'),
            ], 'login');
        }
        $this->recoveryCodes->remove($principal->accountId);

        $this->limiter->clear($this->request->getIPAddress());
        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::TotpDisabled,
            $this->request->getIPAddress(),
        );
        $this->notifySecurityChange('fusiongen.account.totpDisabled', $principal);
        service('session')->setFlashdata(
            'auth.message',
            (string) lang('Ucp.totpDisabled'),
        );

        return $this->result(200, [], 'login');
    }

    public function changeAdminPin(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }
        if (!$this->adminPins->isConfigured($principal)) {
            return $this->result(404, [
                'admin_pin' => (string) lang('Ucp.adminPinNotConfigured'),
            ]);
        }
        $input = $this->adminPinInput();
        if (!$this->validateAdminPin($input, true)) {
            return $this->result(422, $this->validator->getErrors());
        }
        if (!$this->adminPinAttemptAllowed($principal->accountId)) {
            return $this->adminPinBlocked();
        }
        if (
            !$this->passwordMatches(
                $principal->accountId,
                $principal->username,
                $input['current_password'],
            )
            || !$this->adminPins->verifyAndUnlock(
                $principal,
                $input['current_pin'],
            )
        ) {
            return $this->adminPinFailed($principal);
        }

        if (!$this->adminPins->change($principal, $input['new_pin'])) {
            return $this->result(503, [
                'admin_pin' => (string) lang('Ucp.unavailable'),
            ]);
        }
        $this->clearAdminPinAttempts($principal->accountId);
        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::AdminPinChanged,
            $this->request->getIPAddress(),
        );
        $this->notifySecurityChange('fusiongen.account.adminPinChanged', $principal);
        service('session')->setFlashdata(
            'auth.message',
            (string) lang('Ucp.adminPinChanged'),
        );

        return $this->result(200, [], 'login');
    }

    public function resetAdminPin(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }
        if (!$this->adminPins->isConfigured($principal)) {
            return $this->result(404, [
                'admin_pin' => (string) lang('Ucp.adminPinNotConfigured'),
            ]);
        }
        $input = $this->adminPinInput();
        if (!$this->validateAdminPin($input, false)) {
            return $this->result(422, $this->validator->getErrors());
        }
        if (!$this->adminPinAttemptAllowed($principal->accountId)) {
            return $this->adminPinBlocked();
        }

        $totpValid = true;
        try {
            $secret = $this->secrets->supported()
                ? $this->secrets->secret($principal->accountId)
                : null;
            if ($secret !== null) {
                $totpValid = $this->totp->verify($secret, $input['code']);
            }
        } catch (RuntimeException) {
            $totpValid = false;
        }
        if (
            !$this->passwordMatches(
                $principal->accountId,
                $principal->username,
                $input['current_password'],
            )
            || !$totpValid
        ) {
            return $this->adminPinFailed($principal);
        }

        if (!$this->adminPins->change($principal, $input['new_pin'])) {
            return $this->result(503, [
                'admin_pin' => (string) lang('Ucp.unavailable'),
            ]);
        }
        $this->clearAdminPinAttempts($principal->accountId);
        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::AdminPinReset,
            $this->request->getIPAddress(),
        );
        $this->notifySecurityChange('fusiongen.account.adminPinReset', $principal);
        service('session')->setFlashdata(
            'auth.message',
            (string) lang('Ucp.adminPinChanged'),
        );

        return $this->result(200, [], 'login');
    }

    public function revokeSession(string $sessionHash): ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setStatusCode(405);
        }

        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }
        $input = ['session_hash' => strtolower(trim($sessionHash))];
        if (!$this->validateData($input, [
            'session_hash' => 'required|regex_match[/^[a-f0-9]{64}$/D]',
        ])) {
            return $this->result(404, [
                'session' => (string) lang('Ucp.sessionNotFound'),
            ]);
        }

        $revoked = $this->deviceSessions->revoke(
            $this->sessionGuard->realmId(),
            $principal->accountId,
            $input['session_hash'],
        );
        if (!$revoked) {
            return $this->result(404, [
                'session' => (string) lang('Ucp.sessionNotFound'),
            ]);
        }

        service('session')->setFlashdata(
            'ucp.message',
            (string) lang('Ucp.sessionRevoked'),
        );
        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::DeviceSessionRevoked,
            $this->request->getIPAddress(),
        );
        try {
            module_service('ucp', 'securityNotifications')->sessionRevoked(
                $principal,
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message('warning', 'Session-revocation notification could not be queued: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->result(200, []);
    }

    public function revokeOtherSessions(): ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setStatusCode(405);
        }

        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }

        if (!$this->deviceSessions->revokeOthers(
            $this->sessionGuard->realmId(),
            $principal->accountId,
        )) {
            return $this->result(503, [
                'session' => (string) lang('Ucp.sessionsUnavailable'),
            ]);
        }
        service('session')->setFlashdata(
            'ucp.message',
            (string) lang('Ucp.otherSessionsRevoked'),
        );
        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::OtherDeviceSessionsRevoked,
            $this->request->getIPAddress(),
        );
        try {
            module_service('ucp', 'securityNotifications')->otherSessionsRevoked(
                $principal,
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message('warning', 'Session-revocation notification could not be queued: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->result(200, []);
    }

    /**
     * @return array{
     *     current_password: string,
     *     current_pin: string,
     *     new_pin: string,
     *     new_pin_confirm: string,
     *     code: string
     * }
     */
    private function adminPinInput(): array
    {
        return [
            'current_password' => (string) $this->request->getPost(
                'current_password',
            ),
            'current_pin' => (string) $this->request->getPost('current_pin'),
            'new_pin' => (string) $this->request->getPost('new_pin'),
            'new_pin_confirm' => (string) $this->request->getPost(
                'new_pin_confirm',
            ),
            'code' => trim((string) $this->request->getPost('code')),
        ];
    }

    /** @param array<string, string> $input */
    private function validateAdminPin(array $input, bool $requireCurrentPin): bool
    {
        $pinRule = $this->adminSecurity->credentialRules();
        $rules = [
            'current_password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength() . ']',
            'new_pin' => $pinRule,
            'new_pin_confirm' => 'required|matches[new_pin]',
            'code' => 'permit_empty|regex_match[/^[0-9]{6}$/D]',
        ];
        if ($requireCurrentPin) {
            $rules['current_pin'] = $this->adminSecurity->credentialRules(false);
        }

        return $this->validateData($input, $rules, [
            'current_password' => [
                'required' => (string) lang('Ucp.invalidPassword'),
                'min_length' => (string) lang('Ucp.invalidPassword'),
                'max_length' => (string) lang('Ucp.invalidPassword'),
            ],
            'current_pin' => [
                'required' => (string) lang('Ucp.adminPinInvalid'),
                'min_length' => (string) lang('Ucp.adminPinInvalid'),
                'max_length' => (string) lang('Ucp.adminPinInvalid'),
            ],
            'new_pin' => [
                'required' => (string) lang('Ucp.adminPinInvalid'),
                'min_length' => (string) lang('Ucp.adminPinInvalid'),
                'max_length' => (string) lang('Ucp.adminPinInvalid'),
            ],
            'new_pin_confirm' => [
                'required' => (string) lang('Ucp.adminPinMismatch'),
                'matches' => (string) lang('Ucp.adminPinMismatch'),
            ],
            'code' => [
                'regex_match' => (string) lang('Ucp.totpInvalid'),
            ],
        ]);
    }

    private function adminPinAttemptAllowed(int $accountId): bool
    {
        return $this->adminPinLimiter->secondsBlocked(
            $this->adminPins->realmId(),
            $accountId,
            $this->request->getIPAddress(),
        ) === 0;
    }

    private function adminPinBlocked(): ResponseInterface
    {
        $principal = $this->identity->current();
        $seconds = $principal === null ? 0 : $this->adminPinLimiter->secondsBlocked(
            $this->adminPins->realmId(),
            $principal->accountId,
            $this->request->getIPAddress(),
        );
        $this->response->setHeader('Retry-After', (string) $seconds);

        return $this->result(429, [
            'admin_pin' => (string) lang('Ucp.tooManyAttempts'),
        ]);
    }

    private function adminPinFailed(Principal $principal): ResponseInterface
    {
        $this->adminPinLimiter->recordFailure(
            $this->adminPins->realmId(),
            $principal->accountId,
            $this->request->getIPAddress(),
        );
        if (!$this->adminPinAttemptAllowed($principal->accountId)) {
            $this->notifySecurityChange(
                'fusiongen.account.suspiciousAdminPinAttempts',
                $principal,
            );
        }

        return $this->result(422, [
            'admin_pin' => (string) lang('Ucp.adminPinVerificationFailed'),
        ]);
    }

    private function clearAdminPinAttempts(int $accountId): void
    {
        $this->adminPinLimiter->clear(
            $this->adminPins->realmId(),
            $accountId,
            $this->request->getIPAddress(),
        );
    }

    /** @return array{current_password: string, code: string} */
    private function input(): array
    {
        return [
            'current_password' => (string) $this->request->getPost(
                'current_password',
            ),
            'code' => trim((string) $this->request->getPost('code')),
        ];
    }

    /** @param array{current_password: string, code: string} $input */
    private function valid(array $input): bool
    {
        return $this->validateData($input, [
            'current_password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength()
                . ']',
            'code' => 'required|regex_match[/^[0-9]{6}$/D]',
        ], [
            'current_password' => [
                'required' => (string) lang('Ucp.invalidPassword'),
                'min_length' => (string) lang('Ucp.invalidPassword'),
                'max_length' => (string) lang('Ucp.invalidPassword'),
            ],
            'code' => [
                'required' => (string) lang('Ucp.totpInvalid'),
                'regex_match' => (string) lang('Ucp.totpInvalid'),
            ],
        ]);
    }

    private function passwordMatches(
        int $accountId,
        string $username,
        string $password,
    ): bool {
        $principal = $this->credentials->verify($username, $password);

        return $principal !== null && $principal->accountId === $accountId;
    }

    private function allowedAttempt(): bool
    {
        return $this->limiter->secondsBlocked(
            $this->request->getIPAddress(),
        ) === 0;
    }

    private function blocked(): ResponseInterface
    {
        $seconds = $this->limiter->secondsBlocked(
            $this->request->getIPAddress(),
        );
        $this->response->setHeader('Retry-After', (string) $seconds);

        return $this->result(429, [
            'security' => (string) lang('Ucp.tooManyAttempts'),
        ]);
    }

    private function failed(Principal $principal): ResponseInterface
    {
        $this->limiter->recordFailure($this->request->getIPAddress());
        if (!$this->allowedAttempt()) {
            $this->notifySecurityChange(
                'fusiongen.auth.suspiciousTotpAttempts',
                $principal,
            );
        }

        return $this->result(422, [
            'security' => (string) lang('Ucp.totpVerificationFailed'),
        ]);
    }

    private function invalidateSessions(int $accountId): bool
    {
        if (!$this->sessionGuard->invalidate($accountId)) {
            return false;
        }

        $this->identity->signOut();
        $this->deviceSessions->revokeOthers(
            $this->sessionGuard->realmId(),
            $accountId,
        );

        return true;
    }

    private function rotateSessions(Principal $principal): bool
    {
        try {
            if (!$this->sessionGuard->invalidate($principal->accountId)) {
                return false;
            }

            $resumed = $this->identity->resume(
                $principal,
                $this->sessionGuard->realmId(),
                $this->sessionGuard->version($principal->accountId),
                notifyNewLogin: false,
            );
            if ($resumed) {
                $this->deviceSessions->revokeOthers(
                    $this->sessionGuard->realmId(),
                    $principal->accountId,
                );
            }

            return $resumed;
        } catch (Throwable) {
            $this->identity->signOut();

            return false;
        }
    }

    /** @param list<string> $codes */
    private function storeRecoveryCodes(array $codes): bool
    {
        try {
            $payload = json_encode($codes, JSON_THROW_ON_ERROR);
            service('session')->setFlashdata(
                self::RECOVERY_CODE_FLASH_KEY,
                self::RECOVERY_CODE_FLASH_PREFIX . base64_encode(
                    $this->encrypter->encrypt($payload),
                ),
            );

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function notifySecurityChange(
        string $eventName,
        Principal $principal,
    ): void {
        try {
            Events::trigger(
                $eventName,
                $principal,
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'Account security notification event failed: {message}',
                ['message' => $exception->getMessage()],
            );
        }
    }

    /** @return list<string>|null */
    private function takeRecoveryCodes(): ?array
    {
        $encrypted = service('session')->getFlashdata(
            self::RECOVERY_CODE_FLASH_KEY,
        );
        if (
            !is_string($encrypted)
            || !str_starts_with($encrypted, self::RECOVERY_CODE_FLASH_PREFIX)
        ) {
            return null;
        }

        try {
            $binary = base64_decode(
                substr($encrypted, strlen(self::RECOVERY_CODE_FLASH_PREFIX)),
                true,
            );
            if (!is_string($binary)) {
                return null;
            }
            $codes = json_decode(
                $this->encrypter->decrypt($binary),
                true,
                8,
                JSON_THROW_ON_ERROR,
            );
            if (!is_array($codes) || $codes === []) {
                return null;
            }
            foreach ($codes as $code) {
                if (
                    !is_string($code)
                    || $this->recoveryCodes->normalize($code) === null
                ) {
                    return null;
                }
            }

            return array_values($codes);
        } catch (Throwable) {
            return null;
        }
    }

    /** @param array<string, string> $errors */
    private function result(
        int $status,
        array $errors,
        string $redirect = 'ucp/security',
    ): ResponseInterface {
        if (!$this->request->isAJAX()) {
            if ($errors !== []) {
                service('session')->setFlashdata(
                    'ucp.message',
                    implode(' ', $errors),
                );
            }

            return $this->response->redirect(site_url($redirect));
        }

        return $this->response->setStatusCode($status)->setJSON([
            'status' => $status < 400 ? 'success' : 'error',
            'errors' => $errors,
            'redirect' => site_url($redirect),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'security',
            'tabTwoFactor',
            'tabEmails',
            'tabSessions',
            'tabAdminPin',
            'securityEmails',
            'securityEmailsHelp',
            'save',
            'totpUnsupported',
            'totpEnabledDescription',
            'totpSetupDescription',
            'totpManualKey',
            'totpOpenAuthenticator',
            'totpQrCode',
            'totpQrInstructions',
            'currentPassword',
            'totpCode',
            'totpEnable',
            'totpDisable',
            'recoveryCodesHeading',
            'recoveryCodesDescription',
            'recoveryCodesOneTimeWarning',
            'recoveryCodesRemaining',
            'recoveryCodesUnavailable',
            'regenerateRecoveryCodes',
            'regenerateRecoveryCodesDescription',
            'recoveryCodesRegenerated',
            'copyRecoveryCodes',
            'recoveryCodesCopied',
            'printRecoveryCodes',
            'backToSecurity',
            'adminPinHeading',
            'adminPinDescription',
            'currentAdminPin',
            'newAdminPin',
            'confirmAdminPin',
            'changeAdminPin',
            'forgotAdminPin',
            'forgotAdminPinDescription',
            'resetAdminPin',
            'adminPinFirstAccess',
            'unavailable',
            'activeSessions',
            'activeSessionsDescription',
            'sessionsUnavailable',
            'currentSession',
            'rememberedDevice',
            'temporarySession',
            'sessionDevice',
            'sessionIp',
            'sessionCreated',
            'sessionLastSeen',
            'sessionExpires',
            'revokeSession',
            'revokeOtherSessions',
            'revokeSessionConfirm',
            'revokeOtherSessionsConfirm',
            'noActiveSessions',
            'unknownDevice',
            'unknownIp',
            'confirm',
            'cancel',
        ];

        return array_combine($keys, array_map(
            static fn (string $key): string => (string) lang('Ucp.' . $key),
            $keys,
        ));
    }
}
