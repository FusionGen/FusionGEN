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
use FusionGen\Authentication\RecoveryAccount;
use FusionGen\Captcha\CaptchaManager;
use FusionGen\Identity\Principal;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Auth\Infrastructure\PasswordRecoveryService;
use Modules\Auth\Infrastructure\RecoveryCaptcha;
use Psr\Log\LoggerInterface;
use Throwable;

/** CI4 recovery endpoints with CSRF, validation and an indistinguishable request response. */
final class PasswordRecoveryController extends Controller
{
    private PasswordRecoveryService $recovery;
    private RecoveryCaptcha $captcha;
    private CaptchaManager $captchaManager;
    private SmartyRenderer $smarty;
    private ThemePageRenderer $theme;
    private Site $site;
    private AuthenticationPasswordPolicy $passwordPolicy;
    private AccountActivityLogger $activity;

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
        $this->recovery = module_service('auth', 'passwordRecovery');
        $this->captcha = module_service('auth', 'recoveryCaptcha');
        $this->captchaManager = service('captchaManager');
        $this->smarty = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        $this->site = config(Site::class);
        $this->passwordPolicy = service('authenticationPasswordPolicy');
        $this->activity = service('accountActivityLogger');
    }

    public function form(): string
    {
        return $this->renderRequestForm();
    }

    public function requestReset(): ResponseInterface|string
    {
        $input = [
            'email' => trim((string) $this->request->getPost('email')),
            'captcha' => trim((string) $this->request->getPost('captcha')),
            'g-recaptcha-response' => trim((string) $this->request->getPost('g-recaptcha-response')),
            'cf-turnstile-response' => trim((string) $this->request->getPost('cf-turnstile-response')),
            'fusion-captcha-response' => trim((string) $this->request->getPost('fusion-captcha-response')),
        ];
        if (!$this->validateData($input, ['email' => 'required|valid_email|max_length[254]'])) {
            return $this->invalidRequest($this->validator->getErrors(), $input['email']);
        }
        if ($this->site->useCaptcha && !$this->captchaValid($input)) {
            return $this->invalidRequest([
                'captcha' => (string) lang('Recovery.captchaInvalid'),
            ], $input['email']);
        }

        $this->recovery->request(
            $input['email'],
            $this->request->getIPAddress(),
            $this->serverName() . ': ' . lang('Recovery.resetPassword'),
            (string) lang('Recovery.emailText'),
            (string) lang('Email.passwordRecoveryAction'),
            site_url('password-recovery/reset?token='),
            $this->request->getLocale(),
        );

        $message = (string) lang('Recovery.emailSent');
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(202)->setJSON([
                'message' => $message,
                'csrfHash' => csrf_hash(),
                'mailQueueUrl' => site_url('mail-queue/process'),
            ]);
        }

        return $this->renderRequestForm([], '', $message);
    }

    public function resetForm(): string
    {
        return $this->renderResetForm([], (string) $this->request->getGet('token'));
    }

    public function captcha(): ResponseInterface
    {
        if (!$this->site->useCaptcha || $this->captchaManager->provider() !== CaptchaManager::INBUILT) {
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

    public function reset(): ResponseInterface|string
    {
        $input = [
            'token' => trim((string) $this->request->getPost('token')),
            'new_password' => (string) $this->request->getPost('new_password'),
            'new_password_confirm' => (string) $this->request->getPost(
                'new_password_confirm',
            ),
        ];
        $rules = [
            'token' => 'required|regex_match[/^[a-f0-9]{64}$/]',
            'new_password' => 'required|min_length[12]|max_length['
                . $this->passwordPolicy->maximumLength()
                . ']',
            'new_password_confirm' => 'required|matches[new_password]',
        ];
        if (!$this->validateData($input, $rules)) {
            return $this->invalidReset($this->validator->getErrors(), $input['token']);
        }

        $account = $this->recovery->reset(
            $input['token'],
            $input['new_password'],
        );
        if ($account === null) {
            return $this->invalidReset(['token' => (string) lang('Recovery.invalidToken')], '');
        }
        $this->activity->record(
            $account->id,
            AccountActivityEvent::PasswordChanged,
            $this->request->getIPAddress(),
        );
        $this->notifyPasswordChanged($account);

        $message = (string) lang('Recovery.resetSuccess');
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'message' => $message,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->renderRequestForm([], '', $message);
    }

    private function notifyPasswordChanged(RecoveryAccount $account): void
    {
        $locale = $this->request->getLocale();
        if (preg_match('/^[a-z]{2}$/D', $locale) !== 1) {
            $locale = 'en';
        }

        try {
            Events::trigger(
                'fusiongen.account.passwordChanged',
                new Principal(
                    $account->id,
                    $account->username,
                    $account->username,
                    $locale,
                ),
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'Password-reset notification event failed: {message}',
                ['message' => $exception->getMessage()],
            );
        }
    }

    /** @param array<string, string> $errors */
    private function invalidRequest(array $errors, string $email): ResponseInterface|string
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $errors,
                'csrfHash' => csrf_hash(),
                'captchaUrl' => $this->captchaUrl(),
            ]);
        }

        return $this->response->setStatusCode(422)->setBody($this->renderRequestForm($errors, $email));
    }

    /** @param array<string, string> $errors */
    private function invalidReset(array $errors, string $token): ResponseInterface|string
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $errors,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response->setStatusCode(422)->setBody($this->renderResetForm($errors, $token));
    }

    /** @param array<string, string> $errors */
    private function renderRequestForm(
        array $errors = [],
        string $email = '',
        string $message = '',
    ): string {
        $content = $this->smarty->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'password_recovery.tpl',
            [
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'hasMessage' => $message !== '',
                'message' => $message,
                'email' => $email,
                'actionUrl' => site_url('password-recovery'),
                'captcha' => $this->captchaManager->presentation(
                    $this->site->useCaptcha,
                    $this->request->getLocale(),
                    'password_recovery',
                ),
                'captchaUrl' => $this->captchaUrl(),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => [
                    'captcha' => lang('Recovery.captcha'),
                    'refreshCaptcha' => lang('Recovery.refreshCaptcha'),
                    'unavailable' => lang('Recovery.unavailable'),
                ],
            ],
        );

        return $this->theme->render(
            $content,
            (string) lang('Recovery.title'),
            $this->request->getLocale(),
            scripts: ['js/form-request.js', 'js/recovery.js'],
        );
    }

    /** @param array<string, string> $errors */
    private function renderResetForm(array $errors = [], string $token = ''): string
    {
        $content = $this->smarty->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'password_reset.tpl',
            [
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'token' => $token,
                'actionUrl' => site_url('password-recovery/reset'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'passwordMaximumLength' => $this->passwordPolicy
                    ->maximumLength(),
            ],
        );

        return $this->theme->render(
            $content,
            (string) lang('Recovery.resetPassword'),
            $this->request->getLocale(),
        );
    }

    private function serverName(): string
    {
        $site = config(\Config\Site::class);

        return $site->serverName !== '' ? $site->serverName : $site->title;
    }

    /** @param array<string, string> $input */
    private function captchaValid(array $input): bool
    {
        if ($this->captchaManager->provider() === CaptchaManager::INBUILT) {
            return $this->captcha->verify($input['captcha']);
        }
        if ($this->captchaManager->provider() === CaptchaManager::FUSION) {
            return $this->captchaManager->verifyFusion(
                $input['fusion-captcha-response'] ?? '',
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
                'password_recovery',
            );
        }

        $field = $this->captchaManager->responseField();

        return $this->captchaManager->verifyRemote(
            $input[$field] ?? '',
            $this->request->getIPAddress(),
            'password_recovery',
            $this->request->getUri()->getHost(),
        );
    }

    private function captchaUrl(): string
    {
        return $this->site->useCaptcha
            && $this->captchaManager->provider() === CaptchaManager::INBUILT
            ? site_url('password-recovery/captcha') . '?v=' . rawurlencode((string) microtime(true))
            : '';
    }
}
