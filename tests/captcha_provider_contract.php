<?php

declare(strict_types=1);

use Config\Site;
use FusionGen\Captcha\CaptchaManager;
use FusionGen\Captcha\CaptchaSiteverifyClient;

require __DIR__ . '/../vendor/autoload.php';
if (!defined('APPPATH')) {
    define('APPPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);
}
require_once APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'Site.php';

final class CaptchaClientStub implements CaptchaSiteverifyClient
{
    /** @var array<string, mixed>|null */
    public ?array $result = null;
    public string $endpoint = '';

    /** @var array<string, string> */
    public array $payload = [];

    public function verify(string $endpoint, array $payload): ?array
    {
        $this->endpoint = $endpoint;
        $this->payload = $payload;

        return $this->result;
    }
}

/** @return Site */
function captchaSite(): Site
{
    /** @var Site $site */
    $site = (new ReflectionClass(Site::class))->newInstanceWithoutConstructor();

    return $site;
}

$site = captchaSite();
$client = new CaptchaClientStub();
$manager = new CaptchaManager($site, $client);
if ($manager->provider() !== CaptchaManager::FUSION) {
    throw new RuntimeException('FusionCaptcha must be the local default provider.');
}

$site->captchaProvider = CaptchaManager::RECAPTCHA_V3;
$site->recaptchaSiteKey = 'site_key_123456';
$site->recaptchaSecretKey = 'secret_key_123456';
$site->recaptchaMinimumScore = 60;
$client->result = [
    'success' => true,
    'hostname' => 'example.test',
    'action' => 'login',
    'score' => 0.6,
];
if (!$manager->verifyRemote('token', '127.0.0.1', 'login', 'example.test')) {
    throw new RuntimeException('A valid reCAPTCHA v3 response must pass.');
}
if (
    $client->endpoint !== CaptchaManager::SITEVERIFY_ENDPOINTS[0]
    || $client->payload['secret'] !== $site->recaptchaSecretKey
    || $client->payload['remoteip'] !== '127.0.0.1'
) {
    throw new RuntimeException('reCAPTCHA must use the fixed HTTPS Siteverify endpoint and server-side secret.');
}
$client->result['score'] = 0.59;
if ($manager->verifyRemote('token', '127.0.0.1', 'login', 'example.test')) {
    throw new RuntimeException('reCAPTCHA v3 must enforce the configured score.');
}
$client->result['score'] = 0.9;
$client->result['hostname'] = 'attacker.test';
if ($manager->verifyRemote('token', '127.0.0.1', 'login', 'example.test')) {
    throw new RuntimeException('CAPTCHA verification must bind responses to the current hostname.');
}

$site->captchaProvider = CaptchaManager::TURNSTILE;
$site->turnstileSiteKey = 'site_key_123456';
$site->turnstileSecretKey = 'secret_key_123456';
$client->result = [
    'success' => true,
    'hostname' => 'example.test',
    'action' => 'register',
];
if (!$manager->verifyRemote('token', '127.0.0.1', 'register', 'example.test')) {
    throw new RuntimeException('A valid Turnstile response must pass.');
}
if (
    $client->endpoint !== CaptchaManager::SITEVERIFY_ENDPOINTS[1]
    || preg_match('/^[a-f0-9-]{36}$/D', $client->payload['idempotency_key'] ?? '') !== 1
) {
    throw new RuntimeException('Turnstile must use its fixed endpoint and an idempotency key.');
}
$client->result['action'] = 'login';
if ($manager->verifyRemote('token', '127.0.0.1', 'register', 'example.test')) {
    throw new RuntimeException('Turnstile verification must bind responses to the expected action.');
}

$templates = implode("\n", array_map(
    static fn (string $path): string => (string) file_get_contents($path),
    [
        __DIR__ . '/../modules/auth/Views/login.tpl',
        __DIR__ . '/../modules/auth/Views/password_recovery.tpl',
        __DIR__ . '/../modules/register/Views/register.tpl',
        __DIR__ . '/../themes/default/modules/auth/login.tpl',
        __DIR__ . '/../themes/default/modules/register/register.tpl',
    ],
));
foreach ([
    'www.google.com/recaptcha/api.js',
    'challenges.cloudflare.com/turnstile/v0/api.js',
    "provider === 'fusion_captcha'",
    "provider === 'inbuilt'",
] as $expected) {
    if (!str_contains($templates, $expected)) {
        throw new RuntimeException('CAPTCHA templates are missing provider support: ' . $expected);
    }
}

$clientSource = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Captcha/HttpCaptchaSiteverifyClient.php');
foreach (["'verify' => true", "'allow_redirects' => false", "'timeout' => 7", 'form_params'] as $expected) {
    if (!str_contains($clientSource, $expected)) {
        throw new RuntimeException('Remote CAPTCHA verification lacks secure HTTP handling: ' . $expected);
    }
}

$csp = (string) file_get_contents(__DIR__ . '/../app/Config/ContentSecurityPolicy.php');
foreach (['www.google.com', 'www.gstatic.com', 'challenges.cloudflare.com'] as $host) {
    if (!str_contains($csp, $host)) {
        throw new RuntimeException('CSP support is missing for the configured CAPTCHA provider: ' . $host);
    }
}
if (!str_contains($csp, "workerSrc = ['self']")) {
    throw new RuntimeException('FusionCaptcha workers must be restricted to same-origin assets.');
}
$adminTemplate = (string) file_get_contents(__DIR__ . '/../modules/admin/Views/settings_index.tpl');
if (
    str_contains($adminTemplate, 'value="{$settings.site.recaptchaSecretKey}')
    || str_contains($adminTemplate, 'value="{$settings.site.turnstileSecretKey}')
) {
    throw new RuntimeException('CAPTCHA secret keys must never be rendered back into the admin page.');
}

$fusionController = (string) file_get_contents(
    __DIR__ . '/../modules/auth/Controllers/FusionCaptchaController.php',
);
$fusionRoutes = str_replace(
    "\r\n",
    "\n",
    (string) file_get_contents(__DIR__ . '/../modules/auth/Config/Routes.php'),
);
foreach ([
    'validateData(',
    'getIPAddress()',
    "getHeaderLine('User-Agent')",
    "setHeader('Cache-Control', 'no-store, max-age=0')",
    "setHeader('Retry-After', '60')",
] as $expected) {
    if (!str_contains($fusionController, $expected)) {
        throw new RuntimeException('FusionCaptcha endpoint security is incomplete: ' . $expected);
    }
}
foreach (["->post(\n            'captcha/fusion/challenge'", "->post(\n            'captcha/fusion/redeem'"] as $expected) {
    if (!str_contains($fusionRoutes, $expected)) {
        throw new RuntimeException('FusionCaptcha endpoints must be explicit POST routes.');
    }
}
foreach (['HTTP_X_FORWARDED_FOR', 'Access-Control-Allow-Origin'] as $unsafe) {
    if (str_contains($fusionController, $unsafe)) {
        throw new RuntimeException('FusionCaptcha must not trust proxy headers or enable cross-origin requests.');
    }
}

$fusionClient = (string) file_get_contents(
    __DIR__ . '/../public/assets/fusiongen/js/fusion-captcha.js',
);
$fusionWorker = (string) file_get_contents(
    __DIR__ . '/../public/assets/fusiongen/js/fusion-captcha-worker.js',
);
foreach (['eval(', 'new Function(', 'http://', 'https://'] as $unsafe) {
    if (str_contains($fusionClient . $fusionWorker, $unsafe)) {
        throw new RuntimeException('FusionCaptcha assets must remain local and avoid dynamic code execution.');
    }
}

echo 'CAPTCHA provider contract passed.' . PHP_EOL;
