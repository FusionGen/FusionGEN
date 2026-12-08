<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;

require __DIR__ . '/../vendor/autoload.php';
defined('WRITEPATH') || define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
require __DIR__ . '/../modules/register/Domain/AccountCreatedEvent.php';
require __DIR__ . '/../modules/register/Domain/RegistrationPageOpenedEvent.php';

$root = dirname(__DIR__);
$module = $root . '/modules/register';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$controller = (string) file_get_contents(
    $module . '/Controllers/RegisterController.php',
);
$service = (string) file_get_contents(
    $module . '/Services/RegistrationService.php',
);
$eventDispatcher = (string) file_get_contents(
    $module . '/Services/RegistrationEventDispatcher.php',
);
$accountCreatedEvent = (string) file_get_contents(
    $module . '/Domain/AccountCreatedEvent.php',
);
$pageOpenedEvent = (string) file_get_contents(
    $module . '/Domain/RegistrationPageOpenedEvent.php',
);
$moduleServices = (string) file_get_contents($module . '/Config/Services.php');
$registrar = (string) file_get_contents(
    $module . '/Infrastructure/EmulatorAccountRegistrar.php',
);
$pending = (string) file_get_contents(
    $module . '/Infrastructure/PendingRegistrationRepository.php',
);
$limiter = (string) file_get_contents(
    $module . '/Infrastructure/RegistrationRateLimiter.php',
);
$captcha = (string) file_get_contents(
    $module . '/Infrastructure/RegistrationCaptcha.php',
);
$captchaChallenge = (string) file_get_contents(
    $root . '/app/FusionGen/Captcha/ImageCaptchaChallenge.php',
);
$javascript = (string) file_get_contents(
    $module . '/Assets/js/register-captcha.js',
);
$themeTemplate = (string) file_get_contents(
    $root . '/themes/default/modules/register/register.tpl',
);
$themeLayout = (string) file_get_contents($root . '/themes/default/Views/layout.tpl');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-08-11-000010_CreateRegistrationSupport.php',
);
$configurationFields = require $module . '/Config/Configuration.php';

if (is_dir($root . '/application/modules/register')) {
    $legacyFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        $root . '/application/modules/register',
        FilesystemIterator::SKIP_DOTS,
    ));
    foreach ($legacyFiles as $legacyFile) {
        if ($legacyFile->isFile()) {
            throw new RuntimeException('The migrated Register module retains CI3 files.');
        }
    }
}

if (
    !isset($manifest['permissions']['view'])
    || isset($manifest['roles'])
    || isset($manifest['routeProvider'], $manifest['namespace'])
) {
    throw new RuntimeException('Register manifest metadata is incomplete.');
}
foreach ([
    'email_activation',
    'battle_net',
    'battle_net_scheme',
    'activation_lifetime',
    'request_threshold',
    'block_duration',
] as $field) {
    if (!isset($configurationFields[$field])) {
        throw new RuntimeException('Register configuration is missing: ' . $field);
    }
}
if (isset($manifest['configuration'])) {
    throw new RuntimeException('Register manifest must not contain module configuration.');
}

foreach ([
    "'register'",
    "'register/captcha'",
    "'register/check/username'",
    "'register/check/email'",
    "'register/activate/(:segment)'",
] as $route) {
    if (!str_contains($routes, $route)) {
        throw new RuntimeException('Register route is missing: ' . $route);
    }
}
foreach ([
    'validateData(',
    'isAJAX()',
    'csrf_token()',
    'csrf_hash()',
    'smartyRenderer',
    'themePageRenderer',
    'registration->register(',
    "scripts: ['js/form-request.js', 'js/register-captcha.js']",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Register controller contract is missing: ' . $expected);
    }
}
foreach ([
    'CoreDefinition',
    'EmulatorCredentialCodec',
    'transBegin()',
    'transRollback()',
    "'account_logons'",
    'recordBattleNetAccount(',
] as $expected) {
    if (!str_contains($registrar, $expected)) {
        throw new RuntimeException('Core-specific account creation is missing: ' . $expected);
    }
}
foreach ([
    'EncrypterInterface',
    "hash('sha256', \$token)",
    'hash_hmac(',
    'random_bytes(32)',
    'JSON_THROW_ON_ERROR',
] as $expected) {
    if (!str_contains($pending, $expected)) {
        throw new RuntimeException('Activation storage hardening is missing: ' . $expected);
    }
}
foreach (['FOR UPDATE', "hash_hmac('sha256'", 'transBegin()'] as $expected) {
    if (!str_contains($limiter, $expected)) {
        throw new RuntimeException('Registration rate limiting is not atomic: ' . $expected);
    }
}
foreach (['password_hash(', 'password_verify(', 'random_int(', 'remove($this->sessionKey)'] as $expected) {
    if (!str_contains($captchaChallenge, $expected)) {
        throw new RuntimeException('Registration CAPTCHA is not one-time and server-side.');
    }
}
if (!str_contains($captcha, 'ImageCaptchaChallenge')) {
    throw new RuntimeException('Registration CAPTCHA must use the shared native challenge.');
}
foreach (['FusionFormRequest.fetch(', 'textContent', 'submitting'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Register AJAX support is missing: ' . $expected);
    }
}
if (
    !is_file($module . '/Assets/css/register.css')
    || !str_contains($themeLayout, 'section-pageheader')
    || !str_contains($themeLayout, 'pagebody page page-{$moduleSlug}')
    || !str_contains($themeTemplate, 'input-group')
    || !str_contains($themeTemplate, 'nice_button')
) {
    throw new RuntimeException('Register module and default-theme styling contract is incomplete.');
}
foreach (['innerHTML', 'eval(', 'document.write('] as $forbidden) {
    if (str_contains($javascript, $forbidden)) {
        throw new RuntimeException('Register JavaScript has an unsafe sink: ' . $forbidden);
    }
}
foreach (['fg_registration_attempts', 'fg_pending_registrations', 'token_hash'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Register persistence migration is incomplete: ' . $expected);
    }
}
if (!str_contains($service, 'QueuedMailDispatcher')
    || !str_contains($service, '$this->mail->enqueue(new EmailMessage(')
    || !str_contains($service, '$this->pending->removeToken($token)')) {
    throw new RuntimeException('Email activation must use the native FusionGEN mail system.');
}
foreach ([
    'fusiongen.registration.pageOpened',
    'fusiongen.account.created',
    'catch (Throwable $exception)',
] as $expected) {
    if (!str_contains($eventDispatcher, $expected)) {
        throw new RuntimeException('Registration lifecycle event is incomplete: ' . $expected);
    }
}
if (
    substr_count($service, '$this->events->accountCreated(') !== 1
    || !str_contains($controller, '$this->events->pageOpened(')
    || !str_contains($moduleServices, 'function registrationEvents(')
) {
    throw new RuntimeException('Registration lifecycle events are not wired exactly once.');
}
foreach ([
    'accountId' => 'int',
    'username' => 'string',
    'realmId' => 'int',
    'emulator' => 'string',
    'expansion' => 'int',
] as $field => $type) {
    if (!str_contains(
        $accountCreatedEvent,
        'readonly ' . $type . ' $' . $field,
    )) {
        throw new RuntimeException('Account-created event is missing safe field: ' . $field);
    }
}
foreach (['password', 'email', 'ipAddress', 'token', 'hash'] as $secret) {
    if (preg_match(
        '/public readonly [^$]+\$' . preg_quote($secret, '/') . '\b/i',
        $accountCreatedEvent,
    ) === 1) {
        throw new RuntimeException('Account-created event exposes sensitive data: ' . $secret);
    }
}
if (!str_contains($pageOpenedEvent, 'public readonly string $locale')) {
    throw new RuntimeException('Registration page event must expose only bounded locale context.');
}
$createdEvent = new \Modules\Register\Domain\AccountCreatedEvent(
    42,
    'PLAYER',
    7,
    'vmangos',
    0,
);
if (
    $createdEvent->accountId !== 42
    || $createdEvent->username !== 'PLAYER'
    || $createdEvent->realmId !== 7
    || $createdEvent->emulator !== 'vmangos'
    || $createdEvent->expansion !== 0
) {
    throw new RuntimeException('Account-created event metadata changed unexpectedly.');
}
$openedEvent = new \Modules\Register\Domain\RegistrationPageOpenedEvent('de');
if ($openedEvent->locale !== 'de') {
    throw new RuntimeException('Registration-page event locale changed unexpectedly.');
}

$requiredLanguageKeys = [
    'title',
    'username',
    'email',
    'password',
    'captchaInvalid',
    'activationSubject',
    'configBattleNet',
    'configBattleNetScheme',
];
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/Register.php';
    foreach ($requiredLanguageKeys as $key) {
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException(
                'Register translation is missing for ' . $locale . ': ' . $key,
            );
        }
    }
}

$compile = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-register-smarty-'
    . bin2hex(random_bytes(8));
try {
    $renderer = new SmartyRenderer($compile);
    $html = $renderer->render($module . '/Views', 'register.tpl', [
        'errors' => ['username' => '<unsafe-error>'],
        'hasErrors' => true,
        'username' => '<unsafe-user>',
        'email' => 'test@example.com',
        'formUrl' => '/register',
        'usernameCheckUrl' => '/register/check/username',
        'emailCheckUrl' => '/register/check/email',
        'useCaptcha' => true,
        'captcha' => [
            'required' => true,
            'provider' => 'inbuilt',
            'siteKey' => '',
            'theme' => 'auto',
            'locale' => 'en',
            'action' => 'register',
        ],
        'captchaUrl' => '/register/captcha',
        'csrfName' => 'csrf_token',
        'csrfHash' => '<unsafe-token>',
        'text' => require $module . '/Language/en/Register.php',
    ]);
    if (
        !str_contains($html, '&lt;unsafe-error&gt;')
        || !str_contains($html, '&lt;unsafe-user&gt;')
        || !str_contains($html, '&lt;unsafe-token&gt;')
    ) {
        throw new RuntimeException('Register Smarty output must remain escaped.');
    }
    $renderer->render($module . '/Views', 'message.tpl', [
        'title' => 'Title',
        'message' => '<unsafe-message>',
        'continueUrl' => '/',
        'continueLabel' => 'Continue',
    ]);
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo 'Register module contract passed.' . PHP_EOL;
