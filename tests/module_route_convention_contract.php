<?php

declare(strict_types=1);

use FusionGen\Modules\Routes\AutoRouteController;
use FusionGen\Modules\Routes\ModuleRouteRegistrar;

require __DIR__ . '/../app/FusionGen/Modules/Routes/AutoRouteController.php';
require __DIR__ . '/../app/FusionGen/Modules/Routes/ModuleRouteRegistrar.php';

final class RouteConventionContractAdminController implements AutoRouteController
{
}

$registrar = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Modules/Routes/ModuleRouteRegistrar.php');
$validator = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Packages/Ci4ManifestValidator.php');
$moduleConfig = (string) file_get_contents(__DIR__ . '/../app/Config/Modules.php');

foreach (["namespace . '\\\\Config\\\\Routes'", "'Config' . DIRECTORY_SEPARATOR . 'Routes.php'", 'hasRouteFile'] as $expected) {
    if (!str_contains($registrar, $expected)) {
        throw new RuntimeException('Enabled modules must discover their standard route provider automatically.');
    }
}
if (
    !str_contains($registrar, 'AutoRouteController') ||
    !str_contains($registrar, 'discoverAutomaticRoutes') ||
    !is_file(__DIR__ . '/../app/FusionGen/Modules/Routes/AutoRouteController.php')
) {
    throw new RuntimeException('Convention routes must require an explicit, safe controller opt-in.');
}
foreach (['assertPublicController', "str_ends_with(\$reflection->getShortName(), 'AdminController')", 'AdminPageRenderer', 'requires explicit module routes'] as $expected) {
    if (!str_contains($registrar, $expected)) {
        throw new RuntimeException('Convention routing must reject administrative controllers: ' . $expected);
    }
}
$registrarReflection = new ReflectionClass(ModuleRouteRegistrar::class);
$registrarInstance = $registrarReflection->newInstanceWithoutConstructor();
$publicControllerGuard = $registrarReflection->getMethod('assertPublicController');
try {
    $publicControllerGuard->invoke(
        $registrarInstance,
        new ReflectionClass(RouteConventionContractAdminController::class),
    );
    throw new RuntimeException('Administrative convention controller was accepted.');
} catch (LogicException) {
}
foreach (["'namespace' => ''", '$routes->group('] as $expected) {
    if (!str_contains($registrar, $expected)) {
        throw new RuntimeException('Module controller routes must resolve from the root module namespace: ' . $expected);
    }
}
if (str_contains($registrar, "['routeProvider']") || str_contains($registrar, "['namespace']") || str_contains($validator, "['routeProvider']") || str_contains($validator, "['namespace']")) {
    throw new RuntimeException('Module manifests must not require namespace or route-provider boilerplate.');
}
if (preg_match('/\$aliases\s*=\s*\[[^]]*[\'\"]routes[\'\"]/', $moduleConfig) === 1) {
    throw new RuntimeException('CI4 route-file discovery must not include class-based module route providers a second time.');
}
foreach (['admin', 'news', 'page'] as $module) {
    $manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/' . $module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    if (array_key_exists('routeProvider', $manifest) || array_key_exists('namespace', $manifest)) {
        throw new RuntimeException('Native module manifests must not declare namespaces or route providers.');
    }
}

echo "Module route convention contract passed.\n";
