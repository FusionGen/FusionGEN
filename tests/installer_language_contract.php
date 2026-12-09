<?php

declare(strict_types=1);

$root = __DIR__ . '/../app/Language/';
$required = [
    'placeholderHost', 'placeholderUser', 'placeholderPassword',
    'placeholderCmsDatabase', 'placeholderAuthDatabase', 'placeholderCharacterDatabase',
    'placeholderWorldDatabase', 'placeholderSourceDatabase', 'placeholderOwnerUsername',
    'placeholderAdminPassword', 'placeholderAdminPasswordConfirm', 'placeholderRealmHost',
    'placeholderRealmName', 'placeholderConsoleUsername', 'placeholderConsolePassword',
    'placeholderSiteTitle', 'placeholderSiteDescription',
    'databaseTitle', 'testSaveConnections', 'finishTitle', 'activateLock', 'installTitle', 'serverChecks',
    'ownerTitle', 'ownerExplanation', 'realmsTitle', 'schemaBeforeRealms', 'settingsTitle', 'saveSettings',
    'connectionCredentialsRejected', 'connectionDatabaseMissing', 'connectionDatabaseAccessDenied',
    'connectionHostNotFound', 'connectionServerUnavailable', 'connectionLimitReached', 'connectionUnknown',
    'schemaInitializationFailed', 'accountNotFound',
    'finishReadyMessage', 'finishNotReadyMessage',
    'upgradeTitle', 'upgradeNew', 'upgradeChoice', 'upgradeIntro', 'upgradeWarning', 'upgradeSource',
    'upgradeTarget', 'upgradeConfirm', 'upgradeStart', 'upgradeProgress', 'upgradeRun', 'upgradeReady',
    'upgradeActivate', 'upgradeFailedHelp', 'upgradeSameDatabase', 'upgradeTargetNotEmpty',
    'upgradeUnsupportedIdentifier', 'upgradeUnsupportedObjects', 'upgradeNotV2', 'upgradeStateFailed',
    'upgradeExpired', 'upgradeBusy', 'upgradeInterrupted', 'upgradeTargetChanged', 'upgradeCopyFailed',
    'upgradeSourceChanged', 'upgradeBalanceMismatch', 'upgradeNotReady', 'upgradeConnectionFailed',
    'upgradeMigrationFailed', 'upgradePhase_copy', 'upgradePhase_migrate', 'upgradePhase_ready',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $phrases = require $root . $locale . '/Installer.php';
    foreach ($required as $key) {
        if (!isset($phrases[$key]) || !is_string($phrases[$key]) || $phrases[$key] === '') {
            throw new RuntimeException('Installer language phrase is missing: ' . $locale . '.' . $key);
        }
    }
}

foreach (glob(__DIR__ . '/../app/Views/install/*.tpl') ?: [] as $template) {
    $contents = (string) file_get_contents($template);
    if (!str_contains($contents, "{lang('") || !str_contains($contents, "'installer')")) {
        throw new RuntimeException('Installer Smarty view must use the legacy-compatible lang phrase syntax: ' . basename($template));
    }
}

$controller = (string) file_get_contents(__DIR__ . '/../app/Controllers/InstallerController.php');
if (!str_contains($controller, "lang('Installer.' . \$key)") || !str_contains($controller, "lang('Installer.finishReadyMessage')")) {
    throw new RuntimeException('Installer controller visible messages must come from the global language files.');
}

echo "Installer language contract passed.\n";
