<?php

declare(strict_types=1);

$controller = (string) file_get_contents(__DIR__ . '/../app/Controllers/InstallerController.php');
$repository = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Installation/InstallerRealmRepository.php');
$routes = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');
$template = (string) file_get_contents(__DIR__ . '/../app/Views/install/realms.tpl');

foreach (['saveRealm()', 'validateData($input, $this->realmRules())', "'emulator' => 'required|in_list[", 'realmRepository()', 'connectionTester->test(', "service('realmConsoleTransport')->probe", "'char_hostname'", "'world_hostname'"] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Realm installer must use native validation and connection checks: ' . $expected);
    }
}
foreach (['$consoleProbeFailed = true;', "'installer_console_warning'", "log_message('warning'"] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('An offline realm console must warn without blocking realm persistence: ' . $expected);
    }
}
foreach (["->tableExists('realms')", "->table('realms')->insert", "'char_database'", "'world_database'", "'override_hostname_world'", "'override_hostname_char'", 'credentials->encrypt'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Realm installer must preserve the existing multi-realm table contract: ' . $expected);
    }
}
if (!str_contains($routes, "post('install/realms'")) {
    throw new RuntimeException('Saving an installer realm requires an explicit POST route.');
}
foreach (['{$csrfName}', '{$csrfHash}', 'name="realm_name"', "{foreach ['char', 'world'] as \$databaseType}", 'name="{$databaseType}_hostname"', 'name="{$databaseType}_database"', 'name="expansion"', 'name="emulator"'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Realm installer form lacks a required CSRF or multi-realm field: ' . $expected);
    }
}

echo "Installer realms contract passed.\n";
