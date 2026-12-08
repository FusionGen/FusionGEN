<?php

declare(strict_types=1);

$controller = (string) file_get_contents(__DIR__ . '/../modules/admin/Controllers/RealmAdminController.php');
$repository = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Realms/RealmConfigurationRepository.php');
$routes = (string) file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
$index = (string) file_get_contents(__DIR__ . '/../modules/admin/Views/realm_index.tpl');
$form = (string) file_get_contents(__DIR__ . '/../modules/admin/Views/realm_form.tpl');

foreach ([
    'validateData($input, $this->rules())',
    'EmulatorRegistry::slugs()',
    'authenticationRealm(config(Authentication::class)->realmId)',
    '$input[\'char_password\'] = \'\';',
    '$input[\'world_password\'] = \'\';',
    '$input[\'console_password\'] = \'\';',
    'function testConsole(int $id)',
    '$this->console->probe($realm)',
    "'char_hostname' => 'required|max_length[253]|networkHostname'",
    "'world_hostname' => 'required|max_length[253]|networkHostname'",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Realm administration must remain native and credential-safe: ' . $expected);
    }
}

foreach (['CacheInterface', '$this->cache->clean()'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Realm changes do not invalidate cached realm data: ' . $expected);
    }
}

foreach ([
    '->table(\'realms\')->insert',
    '->table(\'realms\')->where(\'id\', $id)->delete()',
    "'override_hostname_char'",
    "'override_hostname_world'",
    'credentials->encrypt',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Realm administration must retain the multi-realm table contract: ' . $expected);
    }
}

foreach ([
    'permission:admin.manage_realms',
    'post(\'admin/realms\'',
    'post(\'admin/realms/(:num)/delete\'',
    'post(\'admin/realms/(:num)/test-console\'',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Realm administration route lacks its CI4 authorization contract: ' . $expected);
    }
}

foreach (['{$csrfName}', '{$csrfHash}', 'name="realm_name"', 'name="char_hostname"', 'name="world_hostname"', 'name="expansion"', 'name="emulator"', 'type="password"'] as $expected) {
    if (!str_contains($form, $expected)) {
        throw new RuntimeException('Realm administration form lacks CSRF or a required safe field: ' . $expected);
    }
}
if (!str_contains($index, 'method="post"')) {
    throw new RuntimeException('Realm deletion must use a POST form.');
}

echo 'Admin realm module contract passed.' . PHP_EOL;
