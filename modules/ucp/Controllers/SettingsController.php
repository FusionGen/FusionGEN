<?php

namespace Modules\Ucp\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\App;
use FusionGen\Audit\AccountActivityEvent;
use FusionGen\Audit\AccountActivityLogger;
use FusionGen\Authentication\AuthenticationPasswordPolicy;
use FusionGen\Authentication\CredentialVerifier;
use FusionGen\Authentication\LoginRateLimiter;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Modules\Ucp\Domain\AccountErasureException;
use Modules\Ucp\Domain\ProfileUpdateResult;
use Modules\Ucp\Infrastructure\UcpAccountRepository;
use Modules\Ucp\Infrastructure\UcpConfiguration;
use Modules\Ucp\Services\AccountDataExportService;
use Modules\Ucp\Services\AccountErasureService;
use Modules\Ucp\Services\UcpPageRenderer;
use Modules\Ucp\Services\UcpService;
use Psr\Log\LoggerInterface;
use Throwable;

final class SettingsController extends Controller
{
    private IdentityService $identity;
    private UcpAccountRepository $accounts;
    private UcpConfiguration $configuration;
    private LoginRateLimiter $limiter;
    private UcpPageRenderer $pages;
    private UcpService $ucp;
    private AuthenticationPasswordPolicy $passwordPolicy;
    private AccountActivityLogger $activity;
    private CredentialVerifier $credentials;
    private AccountDataExportService $accountDataExport;
    private AccountErasureService $accountErasure;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache');
        $this->identity = service('identity');
        $this->accounts = module_service('ucp', 'accounts');
        $this->configuration = module_service('ucp', 'configuration');
        $this->limiter = service('loginRateLimiter');
        $this->pages = module_service('ucp', 'pages');
        $this->ucp = module_service('ucp', 'ucp');
        $this->passwordPolicy = service('authenticationPasswordPolicy');
        $this->activity = service('accountActivityLogger');
        $this->credentials = service('credentialVerifier');
        $this->accountDataExport = module_service('ucp', 'accountDataExport');
        $this->accountErasure = module_service('ucp', 'accountErasure');
    }

    public function index(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }
        $account = $this->accounts->overview($principal->accountId);
        if ($account === null) {
            return $this->response
                ->setStatusCode(503)
                ->setBody((string) lang('Ucp.unavailable'));
        }

        $locales = [];
        foreach (config(App::class)->supportedLocales as $locale) {
            $locales[] = [
                'code' => $locale,
                'label' => (string) lang('Ucp.locale_' . $locale),
                'selected' => $locale === $principal->locale,
            ];
        }
        $totpEnabled = false;
        try {
            $secrets = module_service('auth', 'totpSecrets');
            $totpEnabled = $secrets->supported()
                && $secrets->secret($principal->accountId) !== null;
        } catch (\RuntimeException) {
            // Fail closed in the route filter if a protected mutation is submitted.
        }

        return $this->pages->render(
            'settings.tpl',
            (string) lang('Ucp.settings'),
            'settings',
            $this->request->getLocale(),
            [
                'username' => $principal->username,
                'nickname' => (string) ($account['nickname'] ?? ''),
                'location' => (string) ($account['location'] ?? ''),
                'showLanguageChooser' =>
                    $this->configuration->showLanguageChooser,
                'locales' => $locales,
                'profileUrl' => site_url('ucp/settings/profile'),
                'passwordUrl' => site_url('ucp/settings/password'),
                'exportUrl' => site_url('ucp/settings/export'),
                'deleteUrl' => site_url('ucp/settings/delete'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'csrfUrl' => site_url('captcha/csrf'),
                'passwordMaximumLength' => $this->passwordPolicy
                    ->maximumLength(),
                'totpEnabled' => $totpEnabled,
                'message' => (string) service('session')->getFlashdata(
                    'ucp.message',
                ),
                'text' => $this->text(),
            ],
            ['js/form-request.js', 'js/settings.js'],
        );
    }

    public function updateProfile(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }

        $input = [
            'nickname' => $this->postString('nickname', true),
            'location' => $this->postString('location', true),
            'locale' => $this->configuration->showLanguageChooser
                ? strtolower($this->postString('locale', true))
                : $principal->locale,
        ];
        if (!$this->validateData($input, [
            'nickname' => 'required|alpha_numeric|min_length[4]|max_length[24]',
            'location' => 'permit_empty|max_length[32]'
                . '|regex_match[/\A(?:\p{L}|\x20)*\z/u]',
            'locale' => 'required|in_list['
                . implode(',', config(App::class)->supportedLocales)
                . ']',
        ], $this->profileMessages())) {
            return $this->result(422, [
                'status' => 'error',
                'errors' => $this->validator->getErrors(),
            ], 'ucp/settings');
        }

        $result = $this->ucp->updateProfile(
            $principal->accountId,
            $input['nickname'],
            $input['location'],
            $input['locale'],
        );
        if ($result === ProfileUpdateResult::NicknameTaken) {
            return $this->result(409, [
                'status' => 'error',
                'errors' => [
                    'nickname' => (string) lang('Ucp.nicknameTaken'),
                ],
            ], 'ucp/settings');
        }
        if ($result !== ProfileUpdateResult::Updated) {
            return $this->result(503, [
                'status' => 'error',
                'errors' => ['profile' => (string) lang('Ucp.unavailable')],
            ], 'ucp/settings');
        }

        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::ProfileUpdated,
            $this->request->getIPAddress(),
        );

        return $this->success(site_url('ucp/settings'));
    }

    public function updatePassword(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }

        $input = [
            'current_password' => $this->postString('current_password'),
            'new_password' => $this->postString('new_password'),
            'new_password_confirm' => $this->postString(
                'new_password_confirm',
            ),
        ];
        if (!$this->validateData($input, [
            'current_password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength()
                . ']',
            'new_password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength()
                . ']',
            'new_password_confirm' => 'required|matches[new_password]',
        ], $this->passwordMessages())) {
            return $this->result(422, [
                'status' => 'error',
                'errors' => $this->validator->getErrors(),
            ], 'ucp/settings');
        }

        $ipAddress = $this->request->getIPAddress();
        $retryAfter = $this->limiter->secondsBlocked($ipAddress);
        if ($retryAfter > 0) {
            $this->response->setHeader('Retry-After', (string) $retryAfter);

            return $this->result(429, [
                'status' => 'error',
                'errors' => [
                    'current_password' => (string) lang(
                        'Ucp.tooManyAttempts',
                    ),
                ],
                'retryAfter' => $retryAfter,
            ], 'ucp/settings');
        }

        if (!$this->ucp->changePassword(
            $principal->accountId,
            $principal->username,
            $input['current_password'],
            $input['new_password'],
        )) {
            $this->limiter->recordFailure($ipAddress);

            return $this->result(422, [
                'status' => 'error',
                'errors' => [
                    'current_password' => (string) lang('Ucp.invalidPassword'),
                ],
            ], 'ucp/settings');
        }

        $this->limiter->clear($ipAddress);
        $this->activity->record(
            $principal->accountId,
            AccountActivityEvent::PasswordChanged,
            $ipAddress,
        );
        $this->notifyPasswordChanged($principal, $ipAddress);
        service('session')->setFlashdata(
            'auth.message',
            (string) lang('Ucp.passwordChanged'),
        );

        return $this->result(200, [
            'status' => 'success',
            'redirect' => site_url('login'),
            'message' => (string) lang('Ucp.passwordChanged'),
        ], 'auth');
    }

    public function deleteAccount(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }

        $input = [
            'current_password' => $this->postString('current_password'),
            'username_confirmation' => $this->postString(
                'username_confirmation',
                true,
            ),
        ];
        if (!$this->validateData($input, [
            'current_password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength()
                . ']',
            'username_confirmation' => 'required|max_length[32]',
        ], $this->accountDeletionMessages())) {
            return $this->result(422, [
                'status' => 'error',
                'errors' => $this->validator->getErrors(),
            ], 'ucp/settings');
        }

        if (!hash_equals(
            mb_strtolower($principal->username),
            mb_strtolower($input['username_confirmation']),
        )) {
            return $this->result(422, [
                'status' => 'error',
                'errors' => [
                    'username_confirmation' => (string) lang(
                        'Ucp.accountDeletionConfirmationInvalid',
                    ),
                ],
            ], 'ucp/settings');
        }

        $ipAddress = $this->request->getIPAddress();
        $retryAfter = $this->limiter->secondsBlocked($ipAddress);
        if ($retryAfter > 0) {
            $this->response->setHeader('Retry-After', (string) $retryAfter);

            return $this->result(429, [
                'status' => 'error',
                'errors' => [
                    'current_password' => (string) lang(
                        'Ucp.tooManyAttempts',
                    ),
                ],
                'retryAfter' => $retryAfter,
            ], 'ucp/settings');
        }

        $verified = $this->credentials->verify(
            $principal->username,
            $input['current_password'],
        );
        if (
            $verified === null
            || $verified->accountId !== $principal->accountId
        ) {
            $this->limiter->recordFailure($ipAddress);

            return $this->result(422, [
                'status' => 'error',
                'errors' => [
                    'current_password' => (string) lang('Ucp.invalidPassword'),
                ],
            ], 'ucp/settings');
        }

        try {
            $this->accountErasure->erase(
                $principal->accountId,
                $principal->username,
            );
        } catch (AccountErasureException $exception) {
            return $this->result(409, [
                'status' => 'error',
                'errors' => [
                    'accountDeletion' => (string) lang(
                        match ($exception->reason) {
                            AccountErasureException::CHARACTERS_ONLINE =>
                                'Ucp.accountDeletionCharactersOnline',
                            AccountErasureException::REALM_UNAVAILABLE =>
                                'Ucp.accountDeletionRealmUnavailable',
                            AccountErasureException::SCHEMA_UNSUPPORTED =>
                                'Ucp.accountDeletionSchemaUnsupported',
                            default => 'Ucp.accountDeletionFailed',
                        },
                    ),
                ],
            ], 'ucp/settings');
        }

        $this->limiter->clear($ipAddress);
        $this->identity->signOut();
        service('session')->setFlashdata(
            'auth.message',
            (string) lang('Ucp.accountDeleted'),
        );

        return $this->result(200, [
            'status' => 'success',
            'redirect' => site_url('/'),
            'message' => (string) lang('Ucp.accountDeleted'),
        ], '/');
    }

    public function exportAccountData(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }

        $input = [
            'current_password' => $this->postString('current_password'),
        ];
        if (!$this->validateData($input, [
            'current_password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength()
                . ']',
        ], $this->accountExportMessages())) {
            return $this->result(422, [
                'status' => 'error',
                'errors' => $this->validator->getErrors(),
            ], 'ucp/settings');
        }

        $ipAddress = $this->request->getIPAddress();
        $retryAfter = $this->limiter->secondsBlocked($ipAddress);
        if ($retryAfter > 0) {
            $this->response->setHeader('Retry-After', (string) $retryAfter);

            return $this->result(429, [
                'status' => 'error',
                'errors' => [
                    'current_password' => (string) lang(
                        'Ucp.tooManyAttempts',
                    ),
                ],
                'retryAfter' => $retryAfter,
            ], 'ucp/settings');
        }

        $verified = $this->credentials->verify(
            $principal->username,
            $input['current_password'],
        );
        if (
            $verified === null
            || $verified->accountId !== $principal->accountId
        ) {
            $this->limiter->recordFailure($ipAddress);

            return $this->result(422, [
                'status' => 'error',
                'errors' => [
                    'current_password' => (string) lang('Ucp.invalidPassword'),
                ],
            ], 'ucp/settings');
        }

        try {
            $payload = $this->accountDataExport->export(
                $principal->accountId,
                $principal->username,
            );
            $json = json_encode(
                $payload,
                JSON_THROW_ON_ERROR
                    | JSON_PRETTY_PRINT
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE,
            );
        } catch (Throwable $exception) {
            log_message(
                'error',
                'Account data export failed: {message}',
                ['message' => $exception->getMessage()],
            );

            return $this->result(503, [
                'status' => 'error',
                'errors' => [
                    'accountExport' => (string) lang(
                        'Ucp.accountExportFailed',
                    ),
                ],
            ], 'ucp/settings');
        }

        $this->limiter->clear($ipAddress);
        $filename = 'fusiongen-account-data-'
            . $principal->accountId
            . '-'
            . gmdate('Y-m-d')
            . '.json';

        return $this->response
            ->setHeader('Content-Type', 'application/json; charset=UTF-8')
            ->setHeader(
                'Content-Disposition',
                'attachment; filename="' . $filename . '"',
            )
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Length', (string) strlen($json))
            ->setBody($json);
    }

    private function notifyPasswordChanged(
        Principal $principal,
        string $ipAddress,
    ): void {
        try {
            Events::trigger(
                'fusiongen.account.passwordChanged',
                $principal,
                $ipAddress,
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'Password-change notification event failed: {message}',
                ['message' => $exception->getMessage()],
            );
        }
    }

    /** @return array<string, array<string, string>> */
    private function profileMessages(): array
    {
        return [
            'nickname' => [
                'required' => (string) lang('Ucp.nicknameError'),
                'alpha_numeric' => (string) lang('Ucp.nicknameError'),
                'min_length' => (string) lang('Ucp.nicknameError'),
                'max_length' => (string) lang('Ucp.nicknameError'),
            ],
            'location' => [
                'max_length' => (string) lang('Ucp.locationError'),
                'regex_match' => (string) lang('Ucp.locationError'),
            ],
            'locale' => [
                'required' => (string) lang('Ucp.invalidLanguage'),
                'in_list' => (string) lang('Ucp.invalidLanguage'),
            ],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function passwordMessages(): array
    {
        return [
            'current_password' => [
                'required' => (string) lang('Ucp.invalidPassword'),
                'min_length' => (string) lang('Ucp.invalidPassword'),
                'max_length' => (string) lang('Ucp.invalidPassword'),
            ],
            'new_password' => [
                'required' => (string) lang('Ucp.passwordLength'),
                'min_length' => (string) lang('Ucp.passwordLength'),
                'max_length' => (string) lang('Ucp.passwordLength'),
            ],
            'new_password_confirm' => [
                'required' => (string) lang('Ucp.passwordMismatch'),
                'matches' => (string) lang('Ucp.passwordMismatch'),
            ],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function accountDeletionMessages(): array
    {
        return [
            'current_password' => [
                'required' => (string) lang('Ucp.invalidPassword'),
                'min_length' => (string) lang('Ucp.invalidPassword'),
                'max_length' => (string) lang('Ucp.invalidPassword'),
            ],
            'username_confirmation' => [
                'required' => (string) lang(
                    'Ucp.accountDeletionConfirmationInvalid',
                ),
                'max_length' => (string) lang(
                    'Ucp.accountDeletionConfirmationInvalid',
                ),
            ],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function accountExportMessages(): array
    {
        return [
            'current_password' => [
                'required' => (string) lang('Ucp.invalidPassword'),
                'min_length' => (string) lang('Ucp.invalidPassword'),
                'max_length' => (string) lang('Ucp.invalidPassword'),
            ],
        ];
    }

    /** @param array<string, mixed> $payload */
    private function result(
        int $status,
        array $payload,
        string $redirect,
    ): ResponseInterface {
        if (!$this->request->isAJAX()) {
            $message = $payload['message'] ?? null;
            if (!is_string($message) || $message === '') {
                $errors = $payload['errors'] ?? [];
                $message = is_array($errors)
                    ? implode(' ', array_map('strval', $errors))
                    : (string) lang('Ucp.unavailable');
            }
            service('session')->setFlashdata('ucp.message', $message);

            return $this->response->redirect(site_url($redirect));
        }

        $payload['csrfHash'] = csrf_hash();

        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    private function success(string $redirect): ResponseInterface
    {
        service('session')->setFlashdata(
            'ucp.message',
            (string) lang('Ucp.changesSaved'),
        );

        return $this->result(200, [
            'status' => 'success',
            'redirect' => $redirect,
            'message' => (string) lang('Ucp.changesSaved'),
        ], 'ucp/settings');
    }

    private function postString(string $name, bool $trim = false): string
    {
        $value = $this->request->getPost($name);
        if (!is_string($value)) {
            return '';
        }

        return $trim ? trim($value) : $value;
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'settings',
            'username',
            'nickname',
            'location',
            'websiteLanguage',
            'changeInformation',
            'currentPassword',
            'newPassword',
            'confirmPassword',
            'changePassword',
            'totpCode',
            'totpStepUpDescription',
            'changesSaved',
            'unavailable',
            'confirm',
            'deleteAccount',
            'exportAccountData',
            'exportAccountDataHeading',
            'exportAccountDataDescription',
            'exportAccountDataButton',
            'accountExportFailed',
            'deleteAccountHeading',
            'deleteAccountDescription',
            'deleteAccountWarning',
            'deleteAccountConfirmationLabel',
            'deleteAccountConfirmTitle',
            'deleteAccountConfirmText',
            'deleteAccountConfirmButton',
            'cancel',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('Ucp.' . $key),
                $keys,
            ),
        );
    }
}
