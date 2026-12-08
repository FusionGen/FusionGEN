<?php

declare(strict_types=1);

$controller = (string) file_get_contents(__DIR__ . '/../modules/auth/Controllers/AuthController.php');
$routes = (string) file_get_contents(__DIR__ . '/../modules/auth/Config/Routes.php');
$themeTemplate = (string) file_get_contents(__DIR__ . '/../themes/default/modules/auth/login.tpl');
$javascript = (string) file_get_contents(__DIR__ . '/../modules/auth/Assets/js/login-captcha.js');
foreach (['AutoRouteController', 'getIndex()', 'postSubmit()', 'getCaptcha()', 'postLogout()', 'validateData(', "'username' => 'required|alpha_numeric", "'password' => 'required|min_length", 'loginRateLimiter', 'loginCaptcha', 'requiresCaptcha(', 'isAJAX()', 'csrf_token()', 'csrf_hash()'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Native login controller is missing required CI4 protection: ' . $expected);
    }
}
foreach ([
    'fusiongen.auth.suspiciousPasswordAttempts',
    'fusiongen.auth.suspiciousTotpAttempts',
    'pendingTotpPrincipal()',
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Suspicious sign-in alert is missing: ' . $expected);
    }
}
if (preg_match('/\$site->useCaptcha\s+&& \$this->limiter->attempts\(/', $controller) !== 1) {
    throw new RuntimeException('Disabled CAPTCHA must remain disabled regardless of failed login attempts.');
}

foreach (['auth.login', 'auth.login.submit', 'auth.login.captcha', 'auth.logout'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Canonical login route is missing: ' . $expected);
    }
}
foreach (['page-subbody', 'input-group', 'nice_button', 'auth-login-form'] as $expected) {
    if (!str_contains($themeTemplate, $expected)) {
        throw new RuntimeException('Default-theme login structure is missing: ' . $expected);
    }
}
foreach (['FusionFormRequest.fetch(', 'textContent', 'submitting'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Login AJAX support is missing: ' . $expected);
    }
}
foreach (['innerHTML', 'eval(', 'document.write('] as $forbidden) {
    if (str_contains($javascript, $forbidden)) {
        throw new RuntimeException('Login JavaScript has an unsafe sink: ' . $forbidden);
    }
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = require __DIR__ . '/../modules/auth/Language/' . $locale . '/Auth.php';
    if (!isset($language['refreshCaptcha'])) {
        throw new RuntimeException('Login CAPTCHA refresh translation is missing: ' . $locale);
    }
}

$registrar = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Modules/Routes/ModuleRouteRegistrar.php');
foreach (['AutoRouteController', 'discoverAutomaticRoutes', 'methodRoute', "['get', 'post', 'put', 'patch', 'delete']", "'permission:' . \$slug . '.view'"] as $expected) {
    if (!str_contains($registrar, $expected)) {
        throw new RuntimeException('Module convention routing is missing required protection: ' . $expected);
    }
}

$captcha = (string) file_get_contents(__DIR__ . '/../modules/auth/Infrastructure/LoginCaptcha.php');
$captchaChallenge = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Captcha/ImageCaptchaChallenge.php');
if (!str_contains($captcha, 'ImageCaptchaChallenge')) {
    throw new RuntimeException('Login CAPTCHA must use the shared native challenge.');
}
foreach (['password_hash(', 'password_verify(', 'random_int(', 'remove($this->sessionKey)'] as $expected) {
    if (!str_contains($captchaChallenge, $expected)) {
        throw new RuntimeException('Native CAPTCHA must be random, server-side and one-time.');
    }
}

echo "Login controller contract passed.\n";
