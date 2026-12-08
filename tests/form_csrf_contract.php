<?php

declare(strict_types=1);

// Reuse the real CI4 Security/Session fixture, including existing PIN recovery checks.
require __DIR__ . '/admin_access_csrf_contract.php';
require __DIR__ . '/../app/Filters/FormCsrfFilter.php';
require __DIR__ . '/../modules/auth/Controllers/SessionCsrfController.php';

function csrf_token(): string { return $GLOBALS['pinTestServices']['security']->getTokenName(); }
function csrf_hash(): string { return $GLOBALS['pinTestServices']['security']->getHash(); }

$filter = new App\Filters\FormCsrfFilter();
foreach ([
    'Modules\\Auth\\Controllers\\AuthController' => ['postSubmit'],
    'Modules\\Register\\Controllers\\RegisterController' => ['submit', 'checkUsername', 'checkEmail'],
    'Modules\\Auth\\Controllers\\FusionCaptchaController' => ['challenge', 'redeem'],
    'Modules\\Auth\\Controllers\\PasswordRecoveryController' => ['requestReset'],
    'Modules\\Ucp\\Controllers\\SettingsController' => ['updateProfile', 'updatePassword', 'deleteAccount'],
] as $controller => $methods) {
    $router->controller = $controller;
    foreach ($methods as $method) {
        $router->method = $method;
        foreach ([[], [$config->tokenName => str_repeat('0', 128)], [$config->tokenName => ['malformed']]] as $post) {
            $_POST = $post;
            $GLOBALS['pinTestServices']['response'] = new PinCsrfResponse();
            $result = $filter->before(new PinCsrfRequest());
            $payload = json_decode($result->getBody(), true, flags: JSON_THROW_ON_ERROR);
            if ($result->getStatusCode() !== 403 || $payload['error'] !== 'csrf_expired'
                || $payload['csrfName'] !== $config->tokenName || !is_string($payload['csrfHash'])
                || $payload['csrfHash'] === '' || !str_contains($result->getHeaderLine('Cache-Control'), 'no-store')) {
                throw new RuntimeException('Public AJAX rejection must stop before controller with uncached recovery token.');
            }
        }
        $_POST = [$config->tokenName => $security->getHash()];
        if ($filter->before(new PinCsrfRequest()) !== null) throw new RuntimeException('Fresh native token rejected.');
        $_POST = [];
        try {
            $filter->before(new PinCsrfRequest(false));
            throw new RuntimeException('Non-AJAX CSRF behavior changed.');
        } catch (CodeIgniter\Security\Exceptions\SecurityException) {
        }
    }
}
foreach ([['Modules\\Auth\\Controllers\\AuthController', 'postTotp'], ['Modules\\Ucp\\Controllers\\UcpController', 'submit'],
    ['Modules\\Ucp\\Controllers\\SettingsController', 'exportAccountData']] as [$controller, $method]) {
    $router->controller = $controller; $router->method = $method; $_POST = [];
    try {
        $filter->before(new PinCsrfRequest());
        throw new RuntimeException('Unrelated mutation must retain native CSRF rejection.');
    } catch (CodeIgniter\Security\Exceptions\SecurityException) {
    }
}
// The global wrapper must retain the existing PIN-specific, non-replaying response.
$router->controller = 'Modules\\Admin\\Controllers\\AdminAccessController'; $router->method = 'submit';
$GLOBALS['pinTestServices']['response'] = new PinCsrfResponse();
$pin = $filter->before(new PinCsrfRequest());
if (json_decode($pin->getBody(), true)['status'] !== 'csrf_expired') throw new RuntimeException('PIN recovery lost.');

$controller = new Modules\Auth\Controllers\SessionCsrfController();
$reflection = new ReflectionClass($controller);
foreach ([['same-origin', true, 200], ['cross-site', true, 403], ['same-origin', false, 403]] as [$site, $ajax, $expected]) {
    $request = new PinCsrfRequest($ajax);
    $request->setMethod('GET'); $request->setHeader('Sec-Fetch-Site', $site);
    $reflection->getProperty('request')->setValue($controller, $request);
    $reflection->getProperty('response')->setValue($controller, new PinCsrfResponse());
    $before = $securityReflection->getProperty('hash')->getValue($security);
    $result = $controller->token();
    $payload = json_decode($result->getBody(), true, flags: JSON_THROW_ON_ERROR);
    if ($result->getStatusCode() !== $expected || $securityReflection->getProperty('hash')->getValue($security) !== $before
        || !str_contains($result->getHeaderLine('Cache-Control'), 'no-store')
        || ($expected === 403 && isset($payload['csrfHash']))) {
        throw new RuntimeException('CSRF preflight must be same-origin AJAX, uncached and read-only.');
    }
}
$filters = file_get_contents(__DIR__ . '/../app/Config/Filters.php');
if (!str_contains($filters, "'csrf' => FormCsrfFilter::class")) throw new RuntimeException('Global scoped filter not wired.');
echo "Public form native CSRF contract passed.\n";
