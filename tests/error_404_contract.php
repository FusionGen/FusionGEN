<?php

declare(strict_types=1);

$routes = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');
if (
    !str_contains($routes, 'Modules\\\\Errors\\\\Controllers\\\\ErrorController::redirectNotFound')
) {
    throw new RuntimeException('CI4 routes must redirect unmatched pages to /errors.');
}
$moduleRoutes = (string) file_get_contents(__DIR__ . '/../modules/errors/Config/Routes.php');
if (!str_contains($moduleRoutes, "'errors'") || !str_contains($moduleRoutes, 'ErrorController::index')) {
    throw new RuntimeException('The native errors module must own the public /errors route.');
}

$appConfig = (string) file_get_contents(__DIR__ . '/../app/Config/App.php');
if (!str_contains($appConfig, "['en', 'fr', 'es', 'ro', 'de']")) {
    throw new RuntimeException('Migrated Error language catalogues must be supported CI4 locales.');
}

foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $messages = require __DIR__ . '/../modules/errors/Language/' . $locale . '/Errors.php';
    foreach ([
        '404Title',
        '404Long',
        'lost',
        'buttonHome',
    ] as $key) {
        if (!isset($messages[$key]) || !is_string($messages[$key]) || $messages[$key] === '') {
            throw new RuntimeException(sprintf('Missing CI4 Error language key %s for locale %s.', $key, $locale));
        }
    }
}

foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $messages = require __DIR__ . '/../app/Language/' . $locale . '/Error.php';
    foreach ([
        'loginRequiredTitle',
        'loginRequiredHeadline',
        'loginRequiredMessage',
        'buttonLogin',
        'permissionDeniedTitle',
        'permissionDeniedHeadline',
        'permissionDeniedMessage',
    ] as $key) {
        if (!isset($messages[$key]) || !is_string($messages[$key]) || $messages[$key] === '') {
            throw new RuntimeException(sprintf('Missing shared Error language key %s for locale %s.', $key, $locale));
        }
    }
}

$controller = (string) file_get_contents(__DIR__ . '/../modules/errors/Controllers/ErrorController.php');
$renderer = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Rendering/ErrorPageRenderer.php');
$filter = (string) file_get_contents(__DIR__ . '/../app/Filters/AuthenticatedFilter.php');
$permissionFilter = (string) file_get_contents(__DIR__ . '/../app/Filters/PermissionFilter.php');
$authenticationResponder = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Authentication/AuthenticationRequiredResponder.php',
);
$authorizationResponder = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Authorization/AuthorizationDeniedResponder.php',
);
if (
    !str_contains($controller, "redirect(site_url('errors'))")
    || !str_contains($controller, 'setStatusCode(404)')
    || !str_contains($renderer, "'errors/message.tpl'")
) {
    throw new RuntimeException('The canonical 404 page must use the shared Smarty error renderer.');
}
$essential = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Modules/EssentialModules.php');
if (!str_contains($essential, "['admin', 'errors']")) {
    throw new RuntimeException('The errors module must remain an essential boot module.');
}
if (is_file(__DIR__ . '/../app/Controllers/ErrorController.php')) {
    throw new RuntimeException('The old app-level error controller must not remain as a fallback.');
}
if (!str_contains($filter, "service('authenticationRequiredResponder')")) {
    throw new RuntimeException('The auth filter must use the shared login error responder.');
}
if (
    !str_contains($permissionFilter, "service('identity')->current() === null")
    || !str_contains($permissionFilter, "service('authenticationRequiredResponder')")
) {
    throw new RuntimeException('Anonymous permission failures must request authentication.');
}
foreach (['setStatusCode(401)', 'Error.loginRequiredMessage', "site_url('login')"] as $expected) {
    if (!str_contains($authenticationResponder, $expected)) {
        throw new RuntimeException('Protected browser routes need a themed login error: ' . $expected);
    }
}
if (!str_contains($permissionFilter, "service('authorizationDeniedResponder')")) {
    throw new RuntimeException('Authenticated permission failures must use the shared denial responder.');
}
foreach (['setStatusCode(403)', 'Error.permissionDeniedMessage'] as $expected) {
    if (!str_contains($authorizationResponder, $expected)) {
        throw new RuntimeException('Denied browser routes need a themed permission error: ' . $expected);
    }
}

echo "Error 404 contract passed.\n";
