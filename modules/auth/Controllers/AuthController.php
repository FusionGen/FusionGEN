<?php

namespace Modules\Auth\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Site;
use FusionGen\Audit\AccountActivityEvent;
use FusionGen\Audit\AccountActivityLogger;
use FusionGen\Authentication\AuthenticationPasswordPolicy;
use FusionGen\Authentication\LoginRateLimiter;
use FusionGen\Authentication\LoginFlowResult;
use FusionGen\Authentication\LoginService;
use FusionGen\Captcha\CaptchaManager;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use FusionGen\Modules\Routes\AutoRouteController;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Auth\Infrastructure\LoginCaptcha;
use Modules\Auth\Infrastructure\RememberMeConfiguration;
use Modules\Auth\Infrastructure\RememberMeService;
use Psr\Log\LoggerInterface;
use Throwable;

/** Native Auth module login, logout and one-time CAPTCHA endpoints. */
final class AuthController extends Controller implements AutoRouteController
{
    private IdentityService $identity;
    private LoginService $login;
    private LoginRateLimiter $limiter;
    private LoginCaptcha $captcha;
    private CaptchaManager $captchaManager;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;
    private AuthenticationPasswordPolicy $passwordPolicy;
    private AccountActivityLogger $activity;
    private ?RememberMeService $rememberMe = null;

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
        $this->login = module_service('auth', 'login');
        $this->limiter = service('loginRateLimiter');
        $this->captcha = module_service('auth', 'loginCaptcha');
        $this->captchaManager = service('captchaManager');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        $this->passwordPolicy = service('authenticationPasswordPolicy');
        $this->activity = service('accountActivityLogger');
        try {
            $this->rememberMe = module_service('auth', 'rememberMe');
        } catch (\Throwable $exception) {
            log_message('warning', 'Persistent sign-in is unavailable: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }
    }

    public function getIndex(): ResponseInterface|string
    {
        if (trim($this->request->getUri()->getPath(), '/') === 'auth') {
            return $this->response->redirect(site_url('login'));
        }
        if ($this->identity->current() !== null) {
            return $this->response->redirect(site_url('/'));
        }
        if ($this->login->hasPendingTotp()) {
            return $this->response->redirect(site_url('login/totp'));
        }

        return $this->renderForm();
    }

    public function postSubmit(): ResponseInterface|string
    {
        if ($this->identity->current() !== null) {
            return $this->response->redirect(site_url('/'));
        }

        $input = [
            'username' => trim((string) $this->request->getPost('username')),
            'password' => $this->request->getPost('password'),
            'captcha' => trim((string) $this->request->getPost('captcha')),
            'g-recaptcha-response' => trim((string) $this->request->getPost('g-recaptcha-response')),
            'cf-turnstile-response' => trim((string) $this->request->getPost('cf-turnstile-response')),
            'fusion-captcha-response' => trim((string) $this->request->getPost('fusion-captcha-response')),
            'remember' => $this->request->getPost('remember') === '1' ? '1' : '0',
        ];
        if (!$this->validateData($input, [
            'username' => 'required|alpha_numeric|min_length[4]|max_length[32]',
            'password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength()
                . ']',
            'remember' => 'required|in_list[0,1]',
        ])) {
            return $this->invalid(
                $this->validator->getErrors(),
                $input['username'],
                $input['remember'] === '1',
            );
        }

        $ipAddress = $this->request->getIPAddress();
        $retryAfter = $this->limiter->secondsBlocked($ipAddress);
        if ($retryAfter > 0) {
            return $this->blocked(
                $retryAfter,
                $input['username'],
                $input['remember'] === '1',
            );
        }

        if ($this->requiresCaptcha($ipAddress) && !$this->captchaValid($input, $ipAddress)) {
            $this->limiter->recordFailure($ipAddress);

            return $this->invalid(
                ['captcha' => (string) lang('Auth.captchaInvalid')],
                $input['username'],
                $input['remember'] === '1',
            );
        }

        try {
            $result = $this->login->begin(
                $input['username'],
                (string) $input['password'],
                $input['remember'] === '1',
            );
        } catch (\RuntimeException) {
            return $this->unavailable(
                $input['username'],
                $input['remember'] === '1',
            );
        }
        if ($result === LoginFlowResult::InvalidCredentials) {
            $this->recordPasswordFailure($input['username']);

            return $this->authenticationFailed(
                $input['username'],
                $input['remember'] === '1',
            );
        }

        $this->limiter->clear($ipAddress);
        if ($result === LoginFlowResult::SignedIn) {
            $this->applyRememberPreference($input['remember'] === '1');
            $this->recordActivity(AccountActivityEvent::SignedIn);
        }
        $redirect = $result === LoginFlowResult::TotpRequired
            ? site_url('login/totp')
            : site_url('/');

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'redirect' => $redirect,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response->redirect($redirect);
    }

    public function getTotp(): ResponseInterface|string
    {
        if ($this->identity->current() !== null) {
            return $this->response->redirect(site_url('/'));
        }
        if (!$this->login->hasPendingTotp()) {
            return $this->response->redirect(site_url('login'));
        }

        return $this->renderTotp();
    }

    public function postTotp(): ResponseInterface|string
    {
        if ($this->identity->current() !== null) {
            return $this->response->redirect(site_url('/'));
        }

        $input = ['code' => trim((string) $this->request->getPost('code'))];
        if (!$this->validateData($input, [
            'code' => [
                'rules' => [
                    'required',
                    'max_length[14]',
                    'regex_match[/^(?:[0-9]{6}|(?:[23456789A-HJ-NP-Z]{4}[- ]?){2}'
                        . '[23456789A-HJ-NP-Z]{4})$/Di]',
                ],
            ],
        ])) {
            return $this->invalidTotp();
        }

        $ipAddress = $this->request->getIPAddress();
        $retryAfter = $this->limiter->secondsBlocked($ipAddress);
        if ($retryAfter > 0) {
            return $this->blockedTotp($retryAfter);
        }

        $remember = $this->login->rememberRequested();
        $pendingPrincipal = $this->login->pendingTotpPrincipal();
        try {
            $valid = $this->login->completeTotp($input['code']);
        } catch (\RuntimeException) {
            return $this->unavailable('');
        }
        if (!$valid) {
            $this->recordTotpFailure($pendingPrincipal);

            return $this->invalidTotp();
        }

        $this->limiter->clear($ipAddress);
        $this->applyRememberPreference($remember);
        $this->recordActivity(AccountActivityEvent::SignedIn);
        if ($this->login->recoveryCodeWasUsed()) {
            $this->recordActivity(AccountActivityEvent::TotpRecoveryCodeUsed);
            $this->notifyRecoveryCodeUsed();
        }
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'redirect' => site_url('/'),
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response->redirect(site_url('/'));
    }

    public function getCaptcha(): ResponseInterface
    {
        if (
            $this->captchaManager->provider() !== CaptchaManager::INBUILT
            || !$this->requiresCaptcha($this->request->getIPAddress())
        ) {
            return $this->response->setStatusCode(404);
        }

        try {
            return $this->response
                ->setHeader('Content-Type', 'image/png')
                ->setHeader('Cache-Control', 'no-store, max-age=0')
                ->setHeader('Pragma', 'no-cache')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($this->captcha->image());
        } catch (\Throwable) {
            return $this->response->setStatusCode(503);
        }
    }

    public function postLogout(): ResponseInterface
    {
        $this->recordActivity(AccountActivityEvent::SignedOut);
        $this->login->cancel();
        $this->rememberMe?->forget($this->rememberCookie(), $this->response);
        $this->identity->signOut();

        return $this->response->redirect(site_url('/'));
    }

    private function recordActivity(AccountActivityEvent $event): void
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return;
        }

        $this->activity->record(
            $principal->accountId,
            $event,
            $this->request->getIPAddress(),
        );
    }

    private function notifyRecoveryCodeUsed(): void
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return;
        }

        try {
            Events::trigger(
                'fusiongen.auth.totpRecoveryCodeUsed',
                $principal,
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'Recovery-code notification event failed: {message}',
                ['message' => $exception->getMessage()],
            );
        }
    }

    private function recordPasswordFailure(string $username): void
    {
        $ipAddress = $this->request->getIPAddress();
        $this->limiter->recordFailure($ipAddress);
        if ($this->limiter->secondsBlocked($ipAddress) === 0) {
            return;
        }

        $this->triggerSuspiciousAttempt(
            'fusiongen.auth.suspiciousPasswordAttempts',
            $username,
        );
    }

    private function recordTotpFailure(?Principal $principal): void
    {
        $ipAddress = $this->request->getIPAddress();
        $this->limiter->recordFailure($ipAddress);
        if ($principal === null || $this->limiter->secondsBlocked($ipAddress) === 0) {
            return;
        }

        $this->triggerSuspiciousAttempt(
            'fusiongen.auth.suspiciousTotpAttempts',
            $principal,
        );
    }

    private function triggerSuspiciousAttempt(
        string $eventName,
        Principal|string $target,
    ): void {
        try {
            Events::trigger(
                $eventName,
                $target,
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'Suspicious sign-in notification event failed: {message}',
                ['message' => $exception->getMessage()],
            );
        }
    }

    /** @param array<string, string> $errors */
    private function invalid(
        array $errors,
        string $username,
        bool $remember = false,
    ): ResponseInterface|string
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $errors,
                'csrfHash' => csrf_hash(),
                'captchaRequired' => $this->requiresCaptcha(
                    $this->request->getIPAddress(),
                ),
            ]);
        }

        return $this->response
            ->setStatusCode(422)
            ->setBody($this->renderForm($errors, $username, $remember));
    }

    private function blocked(
        int $retryAfter,
        string $username,
        bool $remember = false,
    ): ResponseInterface|string
    {
        $errors = ['login' => (string) lang('Auth.tooManyAttempts')];
        if ($this->request->isAJAX()) {
            return $this->response
                ->setStatusCode(429)
                ->setHeader('Retry-After', (string) $retryAfter)
                ->setJSON([
                    'errors' => $errors,
                    'retryAfter' => $retryAfter,
                    'csrfHash' => csrf_hash(),
                ]);
        }

        return $this->response
            ->setStatusCode(429)
            ->setHeader('Retry-After', (string) $retryAfter)
            ->setBody($this->renderForm($errors, $username, $remember));
    }

    private function authenticationFailed(
        string $username,
        bool $remember = false,
    ): ResponseInterface|string
    {
        $errors = ['login' => (string) lang('Auth.invalidCredentials')];
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(401)->setJSON([
                'errors' => $errors,
                'csrfHash' => csrf_hash(),
                'captchaRequired' => $this->requiresCaptcha(
                    $this->request->getIPAddress(),
                ),
            ]);
        }

        return $this->response
            ->setStatusCode(401)
            ->setBody($this->renderForm($errors, $username, $remember));
    }

    private function invalidTotp(): ResponseInterface|string
    {
        $errors = ['code' => (string) lang('Auth.totpInvalid')];
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(401)->setJSON([
                'errors' => $errors,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response
            ->setStatusCode(401)
            ->setBody($this->renderTotp($errors));
    }

    private function blockedTotp(int $retryAfter): ResponseInterface|string
    {
        $errors = ['code' => (string) lang('Auth.tooManyAttempts')];
        $this->response->setHeader('Retry-After', (string) $retryAfter);
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(429)->setJSON([
                'errors' => $errors,
                'retryAfter' => $retryAfter,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response
            ->setStatusCode(429)
            ->setBody($this->renderTotp($errors));
    }

    private function unavailable(
        string $username,
        bool $remember = false,
    ): ResponseInterface|string
    {
        $errors = ['login' => (string) lang('Auth.unavailable')];
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(503)->setJSON([
                'errors' => $errors,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response
            ->setStatusCode(503)
            ->setBody($this->renderForm($errors, $username, $remember));
    }

    /** @param array<string, string> $errors */
    private function renderTotp(array $errors = []): string
    {
        $content = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'totp.tpl',
            [
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'action' => site_url('login/totp'),
                'codePattern' => '(?:[0-9]{6}|(?:[23456789A-HJ-NP-Za-hj-np-z]{4}'
                    . '[- ]?){2}[23456789A-HJ-NP-Za-hj-np-z]{4})',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => [
                    'heading' => lang('Auth.totpHeading'),
                    'instructions' => lang('Auth.totpInstructions'),
                    'recoveryInstructions' => lang('Auth.totpRecoveryInstructions'),
                    'code' => lang('Auth.totpCode'),
                    'submit' => lang('Auth.totpSubmit'),
                ],
            ],
        );

        return $this->theme->render(
            $content,
            (string) lang('Auth.totpHeading'),
            $this->request->getLocale(),
        );
    }

    /** @param array<string, string> $errors */
    private function renderForm(
        array $errors = [],
        string $username = '',
        bool $remember = false,
    ): string
    {
        $requiresCaptcha = $this->requiresCaptcha($this->request->getIPAddress());
        $site = config(Site::class);
        $content = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'login.tpl',
            [
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'message' => (string) service('session')->getFlashdata(
                    'auth.message',
                ),
                'username' => $username,
                'remember' => $remember,
                'rememberAvailable' => $this->rememberConfiguration()->enabled,
                'loginUrl' => site_url('login'),
                'recoveryUrl' => site_url('password-recovery'),
                'hasRecovery' => $site->hasSmtp,
                'requiresCaptcha' => $requiresCaptcha,
                'captcha' => $this->captchaManager->presentation(
                    $requiresCaptcha,
                    $this->request->getLocale(),
                    'login',
                ),
                'captchaUrl' => $this->captchaManager->provider() === CaptchaManager::INBUILT
                    ? site_url('login/captcha')
                    : '',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'passwordMaximumLength' => $this->passwordPolicy
                    ->maximumLength(),
                'text' => [
                    'heading' => lang('Auth.heading'),
                    'username' => lang('Auth.username'),
                    'password' => lang('Auth.password'),
                    'submit' => lang('Auth.submit'),
                    'captcha' => lang('Auth.captcha'),
                    'refreshCaptcha' => lang('Auth.refreshCaptcha'),
                    'forgotPassword' => lang('Auth.forgotPassword'),
                    'rememberMe' => lang('Auth.rememberMe'),
                    'unavailable' => lang('Auth.unavailable'),
                ],
            ],
        );

        return $this->theme->render(
            $content,
            (string) lang('Auth.heading'),
            $this->request->getLocale(),
            scripts: ['js/form-request.js', 'js/login-captcha.js'],
        );
    }

    private function requiresCaptcha(string $ipAddress): bool
    {
        $site = config(Site::class);

        return $site->useCaptcha
            && $this->limiter->attempts($ipAddress) >= $site->captchaAttempts;
    }

    /** @param array<string, mixed> $input */
    private function captchaValid(array $input, string $ipAddress): bool
    {
        if ($this->captchaManager->provider() === CaptchaManager::INBUILT) {
            return $this->captcha->verify((string) ($input['captcha'] ?? ''));
        }
        if ($this->captchaManager->provider() === CaptchaManager::FUSION) {
            return $this->captchaManager->verifyFusion(
                (string) ($input['fusion-captcha-response'] ?? ''),
                $ipAddress,
                $this->request->getHeaderLine('User-Agent'),
                'login',
            );
        }

        $field = $this->captchaManager->responseField();

        return $this->captchaManager->verifyRemote(
            (string) ($input[$field] ?? ''),
            $ipAddress,
            'login',
            $this->request->getUri()->getHost(),
        );
    }

    private function applyRememberPreference(bool $remember): void
    {
        if ($this->rememberMe === null) {
            return;
        }

        $cookie = $this->rememberCookie();
        $principal = $this->identity->current();
        if ($remember && $principal !== null) {
            $this->rememberMe->issue($principal, $cookie, $this->response);

            return;
        }

        $this->rememberMe->forget($cookie, $this->response);
    }

    private function rememberCookie(): ?string
    {
        $cookie = $this->request->getCookie(
            $this->rememberConfiguration()->cookieName,
        );

        return is_string($cookie) ? $cookie : null;
    }

    private function rememberConfiguration(): RememberMeConfiguration
    {
        /** @var array<string, mixed> $security */
        $security = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config'
            . DIRECTORY_SEPARATOR . 'Security.php';

        return RememberMeConfiguration::fromArray($security);
    }
}
