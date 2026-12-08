<?php

declare(strict_types=1);

$validator = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Packages/Ci4ManifestValidator.php');
$manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/changelog/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$profileManifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/profile/manifest.json'), true, 512, JSON_THROW_ON_ERROR);

foreach (['validatePermissionMetadata', 'validateAdminMetadata', 'isLanguageKey', 'isIcon'] as $expected) {
    if (!str_contains($validator, $expected)) {
        throw new RuntimeException('Module manifest permission/admin metadata must be strictly validated: ' . $expected);
    }
}
if (!str_contains($validator, "array_key_exists('configuration', \$manifest)")) {
    throw new RuntimeException('Module manifests must explicitly reject configuration metadata.');
}
if (!str_contains($validator, "array_key_exists('permissions', \$manifest)")) {
    throw new RuntimeException('Every native module manifest must declare its permission defaults.');
}

foreach (glob(__DIR__ . '/../modules/*/manifest.json') ?: [] as $manifestPath) {
    $moduleManifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($moduleManifest['permissions'] ?? null) || $moduleManifest['permissions'] === []) {
        throw new RuntimeException('Module manifest lacks permission defaults: ' . $manifestPath);
    }
}
if (($manifest['permissions']['view_admin']['default'] ?? null) !== false || ($manifest['admin'][0]['links'][0]['route'] ?? null) !== 'changelog.admin.index') {
    throw new RuntimeException('Permission defaults and admin navigation must remain declarative manifest metadata.');
}
if (isset($manifest['admin'][0]['links'][0]['controller'])) {
    throw new RuntimeException('Native admin manifest links must use named routes, never legacy controller names.');
}
if (($profileManifest['permissions']['viewCharInfos']['default'] ?? null) !== false) {
    throw new RuntimeException('Established camelCase permission names must remain available to existing ACL assignments.');
}
if (!str_contains($validator, "preg_match('/^[a-z][A-Za-z0-9_-]*$/', \$slug)")) {
    throw new RuntimeException('Manifest validation must accept established camelCase permission names.');
}
if (!str_contains($validator, "array_key_exists('roles', \$manifest)")) {
    throw new RuntimeException('Manifest validation must reject role metadata.');
}

echo "Manifest permission and admin metadata contract passed.\n";
