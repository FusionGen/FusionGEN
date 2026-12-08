<?php

namespace Modules\Register\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Site;
use FusionGen\Authentication\AuthenticationPasswordPolicy;
use FusionGen\Captcha\CaptchaManager;
use FusionGen\Identity\IdentityService;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Register\Domain\RegistrationPageOpenedEvent;
use Modules\Register\Infrastructure\RegistrationCaptcha;
use Modules\Register\Infrastructure\RegistrationRateLimiter;
use Modules\Register\Services\RegistrationEventDispatcher;
use Modules\Register\Services\RegistrationResult;
use Modules\Register\Services\RegistrationService;
use Psr\Log\LoggerInterface;
use Throwable;

final class RegisterController extends Controller
{
    private IdentityService $identity;
    private RegistrationService $registration;
    private RegistrationRateLimiter $limiter;
    private RegistrationCaptcha $captcha;
    private CaptchaManager $captchaManager;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;
    private Site $site;
    private AuthenticationPasswordPolicy $passwordPolicy;
    private RegistrationEventDispatcher $events;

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
        $this->registration = module_service('register', 'registration');
        $this->limiter = module_service('register', 'limiter');
        $this->captcha = module_service('register', 'captcha');
        $this->captchaManager = service('captchaManager');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        $this->site = config(Site::class);
        $this->passwordPolicy = service('authenticationPasswordPolicy');
        $this->events = module_service('register', 'registrationEvents');
    }

    public function index(): ResponseInterface|string
    {
        if ($this->identity->current() !== null) {
            return $this->response->redirect(site_url('/'));
        }

        $this->events->pageOpened(new RegistrationPageOpenedEvent(
            $this->request->getLocale(),
        ));

        $referrerId = filter_var($this->request->getGet('r'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $this->renderForm([], '', '', $referrerId === false ? '' : (string) $referrerId);
    }

    public function submit(): ResponseInterface|string
    {
        if ($this->identity->current() !== null) {
            return $this->response->redirect(site_url('/'));
        }

        $retryAfter = $this->limiter->consume($this->request->getIPAddress());
        if ($retryAfter > 0) {
            return $this->blocked($retryAfter);
        }

        $input = $this->input();
        if (!$this->validateData(
            $input,
            $this->validationRules(),
            $this->validationMessages(),
        )) {
            return $this->invalid($this->validator->getErrors(), $input);
        }

        if (
            $this->site->useCaptcha
            && !$this->captchaValid($input)
        ) {
            return $this->invalid([
                'captcha' => (string) lang('Register.captchaInvalid'),
            ], $input);
        }

        $result = $this->registration->register(
            $input['username'],
            $input['email'],
            $input['password'],
            $this->request->getIPAddress(),
            site_url('register/activate'),
            (string) lang('Register.activationSubject'),
            (string) lang('Register.activationMessage'),
            (string) lang('Register.activateAccount'),
            $this->request->getLocale(),
            $input['referrer_id'] === '' ? null : (int) $input['referrer_id'],
        );

        return $this->respondToResult($result, $input);
    }

    public function checkUsername(): ResponseInterface
    {
        return $this->availability('username');
    }

    public function checkEmail(): ResponseInterface
    {
        return $this->availability('email');
    }

    public function captcha(): ResponseInterface
    {
        if (
            $this->identity->current() !== null
            || !$this->site->useCaptcha
            || $this->captchaManager->provider() !== CaptchaManager::INBUILT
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
        } catch (Throwable) {
            return $this->response->setStatusCode(503);
        }
    }

    public function activate(string $token): ResponseInterface|string
    {
        if ($this->identity->current() !== null) {
            return $this->response->redirect(site_url('/'));
        }

        $retryAfter = $this->limiter->consume($this->request->getIPAddress());
        if ($retryAfter > 0) {
            return $this->blocked($retryAfter);
        }

        $result = $this->registration->activate(
            strtolower($token),
            $this->request->getIPAddress(),
        );
        if ($result->status !== RegistrationResult::CREATED) {
            $message = $result->status === RegistrationResult::INVALID_TOKEN
                ? (string) lang('Register.invalidActivation')
                : (string) lang('Register.unavailable');

            return $this->response
                ->setStatusCode($result->status === RegistrationResult::INVALID_TOKEN ? 404 : 503)
                ->setBody($this->renderMessage(
                    (string) lang('Register.activationFailed'),
                    $message,
                    site_url('register'),
                ));
        }

        return $this->complete($result);
    }

    public function success(): ResponseInterface|string
    {
        $result = service('session')->getFlashdata('registration.result');
        if (!is_array($result) || !is_string($result['status'] ?? null)) {
            return $this->response->redirect(site_url('register'));
        }

        $pending = $result['status'] === RegistrationResult::PENDING;
        $accountId = (int) ($result['accountId'] ?? 0);
        $signedIn = ($result['signedIn'] ?? false) === true;
        $continueUrl = $pending
            ? site_url('/')
            : ($signedIn && $accountId > 0
                ? site_url('profile/' . $accountId)
                : site_url('login'));

        return $this->renderMessage(
            (string) lang($pending ? 'Register.activationRequired' : 'Register.created'),
            (string) lang($pending ? 'Register.checkEmail' : 'Register.createdMessage'),
            $continueUrl,
        );
    }

    private function availability(string $field): ResponseInterface
    {
        if ($this->identity->current() !== null) {
            return $this->response->setStatusCode(403)->setJSON([
                'available' => false,
                'csrfHash' => csrf_hash(),
            ]);
        }

        $retryAfter = $this->limiter->consume($this->request->getIPAddress());
        if ($retryAfter > 0) {
            return $this->response
                ->setStatusCode(429)
                ->setHeader('Retry-After', (string) $retryAfter)
                ->setJSON([
                    'available' => false,
                    'retryAfter' => $retryAfter,
                    'csrfHash' => csrf_hash(),
                ]);
        }

        $value = trim((string) $this->request->getPost($field));
        $rules = $field === 'username'
            ? ['username' => 'required|alpha_numeric|min_length[4]|max_length[24]']
            : ['email' => 'required|valid_email|max_length[254]'];
        if (!$this->validateData([$field => $value], $rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'available' => false,
                'csrfHash' => csrf_hash(),
            ]);
        }

        $available = $field === 'username'
            ? $this->registration->usernameAvailable($value)
            : $this->registration->emailAvailable($value);

        return $this->response->setJSON([
            'available' => $available,
            'csrfHash' => csrf_hash(),
        ]);
    }

    /** @return array<string, string> */
    private function input(): array
    {
        return [
            'username' => trim((string) $this->request->getPost('username')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'password' => (string) $this->request->getPost('password'),
            'password_confirm' => (string) $this->request->getPost('password_confirm'),
            'captcha' => trim((string) $this->request->getPost('captcha')),
            'g-recaptcha-response' => trim((string) $this->request->getPost('g-recaptcha-response')),
            'cf-turnstile-response' => trim((string) $this->request->getPost('cf-turnstile-response')),
            'fusion-captcha-response' => trim((string) $this->request->getPost('fusion-captcha-response')),
            'referrer_id' => trim((string) $this->request->getPost('referrer_id')),
        ];
    }

    /** @return array<string, string> */
    private function validationRules(): array
    {
        return [
            'username' => 'required|alpha_numeric|min_length[4]|max_length[24]',
            'email' => 'required|valid_email|max_length[254]',
            'password' => 'required|min_length[6]|max_length['
                . $this->passwordPolicy->maximumLength()
                . ']',
            'password_confirm' => 'required|matches[password]',
            'referrer_id' => 'permit_empty|is_natural_no_zero|max_length[10]',
        ];
    }

    /** @return array<string, array<string, string>> */
    private function validationMessages(): array
    {
        return [
            'username' => [
                'required' => (string) lang('Register.usernameRequired'),
                'alpha_numeric' => (string) lang('Register.usernameCharacters'),
                'min_length' => (string) lang('Register.usernameLength'),
                'max_length' => (string) lang('Register.usernameLength'),
            ],
            'email' => [
                'required' => (string) lang('Register.emailInvalid'),
                'valid_email' => (string) lang('Register.emailInvalid'),
                'max_length' => (string) lang('Register.emailInvalid'),
            ],
            'password' => [
                'required' => (string) lang('Register.passwordLength'),
                'min_length' => (string) lang('Register.passwordLength'),
                'max_length' => (string) lang('Register.passwordLength'),
            ],
            'password_confirm' => [
                'required' => (string) lang('Register.passwordMismatch'),
                'matches' => (string) lang('Register.passwordMismatch'),
            ],
        ];
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $input
     */
    private function invalid(
        array $errors,
        array $input,
        int $status = 422,
    ): ResponseInterface|string {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'errors' => $errors,
                'csrfHash' => csrf_hash(),
                'captchaUrl' => $this->captchaUrl(),
            ]);
        }

        return $this->response
            ->setStatusCode($status)
            ->setBody($this->renderForm($errors, $input['username'], $input['email'], $input['referrer_id']));
    }

    /**
     * @param array<string, string> $input
     */
    private function respondToResult(
        RegistrationResult $result,
        array $input,
    ): ResponseInterface|string {
        if ($result->status === RegistrationResult::USERNAME_UNAVAILABLE) {
            return $this->invalid([
                'username' => (string) lang('Register.usernameUnavailable'),
            ], $input);
        }
        if ($result->status === RegistrationResult::EMAIL_UNAVAILABLE) {
            return $this->invalid([
                'email' => (string) lang('Register.emailUnavailable'),
            ], $input);
        }
        if (!in_array($result->status, [
            RegistrationResult::CREATED,
            RegistrationResult::PENDING,
        ], true)) {
            return $this->invalid([
                'registration' => (string) lang('Register.unavailable'),
            ], $input, 503);
        }

        return $this->complete($result);
    }

    private function complete(RegistrationResult $result): ResponseInterface
    {
        service('session')->setFlashdata('registration.result', [
            'status' => $result->status,
            'accountId' => $result->accountId,
            'signedIn' => $result->signedIn,
        ]);
        $redirect = site_url('register/success');

        return $this->request->isAJAX()
            ? $this->response->setJSON([
                'redirect' => $redirect,
                'csrfHash' => csrf_hash(),
            ])
            : $this->response->redirect($redirect);
    }

    private function blocked(int $retryAfter): ResponseInterface|string
    {
        $errors = ['registration' => (string) lang('Register.tooManyAttempts')];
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
            ->setBody($this->renderForm($errors));
    }

    /** @param array<string, string> $errors */
    private function renderForm(
        array $errors = [],
        string $username = '',
        string $email = '',
        string $referrerId = '',
    ): string {
        $content = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'register.tpl',
            [
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'username' => $username,
                'email' => $email,
                'referrerId' => $referrerId,
                'formUrl' => site_url('register'),
                'usernameCheckUrl' => site_url('register/check/username'),
                'emailCheckUrl' => site_url('register/check/email'),
                'useCaptcha' => $this->site->useCaptcha,
                'captcha' => $this->captchaManager->presentation(
                    $this->site->useCaptcha,
                    $this->request->getLocale(),
                    'register',
                ),
                'captchaUrl' => $this->captchaUrl(),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'passwordMaximumLength' => $this->passwordPolicy
                    ->maximumLength(),
                'text' => $this->text(),
            ],
        );

        return $this->theme->render(
            $content,
            (string) lang('Register.title'),
            $this->request->getLocale(),
            scripts: ['js/form-request.js', 'js/register-captcha.js'],
        );
    }

    private function renderMessage(
        string $title,
        string $message,
        string $continueUrl,
    ): string {
        $content = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'message.tpl',
            [
                'title' => $title,
                'message' => $message,
                'continueUrl' => $continueUrl,
                'continueLabel' => lang('Register.continue'),
            ],
        );

        return $this->theme->render(
            $content,
            $title,
            $this->request->getLocale(),
        );
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'title',
            'username',
            'email',
            'password',
            'confirmPassword',
            'captcha',
            'refreshCaptcha',
            'submit',
            'usernameAvailable',
            'usernameUnavailable',
            'emailAvailable',
            'emailUnavailable',
            'checkingAvailability',
            'unavailable',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('Register.' . $key),
                $keys,
            ),
        );
    }

    private function captchaUrl(): string
    {
        return $this->site->useCaptcha
            && $this->captchaManager->provider() === CaptchaManager::INBUILT
            ? site_url('register/captcha') . '?v=' . rawurlencode((string) microtime(true))
            : '';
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
                'register',
            );
        }

        $field = $this->captchaManager->responseField();

        return $this->captchaManager->verifyRemote(
            $input[$field] ?? '',
            $this->request->getIPAddress(),
            'register',
            $this->request->getUri()->getHost(),
        );
    }
}
