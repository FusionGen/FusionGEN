<?php

declare(strict_types=1);

use FusionGen\Authentication\Totp\TotpRecoveryCodes;
use Smarty\Smarty;

require __DIR__ . '/../vendor/autoload.php';

$reflection = new ReflectionClass(TotpRecoveryCodes::class);
/** @var TotpRecoveryCodes $codes */
$codes = $reflection->newInstanceWithoutConstructor();
foreach ([
    '2345-6789-ABCD' => '23456789ABCD',
    '2345 6789 abcd' => '23456789ABCD',
] as $input => $expected) {
    if ($codes->normalize($input) !== $expected) {
        throw new RuntimeException('Recovery-code normalization is invalid.');
    }
}
foreach (['', '123456', '1111-1111-1111', 'OOOO-OOOO-OOOO'] as $invalid) {
    if ($codes->normalize($invalid) !== null) {
        throw new RuntimeException('An invalid recovery code was accepted.');
    }
}

$generate = $reflection->getMethod('generate');
$generated = [];
for ($index = 0; $index < 100; $index++) {
    $code = $generate->invoke($codes);
    if (!is_string($code) || preg_match('/^[23456789A-HJ-NP-Z]{4}(?:-[23456789A-HJ-NP-Z]{4}){2}$/D', $code) !== 1) {
        throw new RuntimeException('A generated recovery code has an invalid format.');
    }
    $generated[$code] = true;
}
if (count($generated) !== 100) {
    throw new RuntimeException('Recovery code generation produced a duplicate in a small sample.');
}

$repository = str_replace("\r\n", "\n", (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Authentication/Totp/TotpRecoveryCodes.php',
));
foreach ([
    "hash_hkdf(\n            'sha256'",
    "'fusiongen-totp-recovery-codes'",
    "hash_hmac('sha256'",
    "->where('used_at', null)",
    "->update(['used_at'",
    'affectedRows() === 1',
    'transBegin()',
    'transCommit()',
    'transRollback()',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Recovery-code storage security is incomplete: ' . $expected);
    }
}
if (str_contains($repository, "'code' => \$code")) {
    throw new RuntimeException('Plaintext recovery codes must never be persisted.');
}

$migration = (string) file_get_contents(
    __DIR__ . '/../app/Database/Migrations/2026-09-06-000005_CreateTotpRecoveryCodes.php',
);
$installerSql = (string) file_get_contents(__DIR__ . '/../install/SQL/database.sql');
foreach ([$migration, $installerSql] as $schema) {
    foreach (['fg_totp_recovery_codes', 'realm_id', 'account_id', 'code_hash', 'used_at'] as $column) {
        if (!str_contains($schema, $column)) {
            throw new RuntimeException('Recovery-code schema is incomplete: ' . $column);
        }
    }
}

$login = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Authentication/LoginService.php',
);
$authController = (string) file_get_contents(
    __DIR__ . '/../modules/auth/Controllers/AuthController.php',
);
$ucpController = (string) file_get_contents(
    __DIR__ . '/../modules/ucp/Controllers/SecurityController.php',
);
$routes = (string) file_get_contents(__DIR__ . '/../modules/ucp/Config/Routes.php');
foreach ([
    'recoveryCodes?->consume',
    'recoveryCodeWasUsed',
] as $expected) {
    if (!str_contains($login, $expected)) {
        throw new RuntimeException('Recovery-code login integration is incomplete: ' . $expected);
    }
}
if (!str_contains($authController, 'AccountActivityEvent::TotpRecoveryCodeUsed')) {
    throw new RuntimeException('Recovery-code use is not written to the account audit log.');
}
foreach ([
    'generateAndReplace(',
    'storeRecoveryCodes(',
    'RECOVERY_CODE_FLASH_PREFIX',
    'encrypter->encrypt(',
    'AccountActivityEvent::TotpRecoveryCodesRegenerated',
    'recoveryCodes->remove(',
] as $expected) {
    if (!str_contains($ucpController, $expected)) {
        throw new RuntimeException('Recovery-code UCP lifecycle is incomplete: ' . $expected);
    }
}
foreach (['ucp/security/recovery-codes', 'regenerateRecoveryCodes'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Recovery-code routes are incomplete: ' . $expected);
    }
}

foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $auth = require __DIR__ . '/../modules/auth/Language/' . $locale . '/Auth.php';
    $ucp = require __DIR__ . '/../modules/ucp/Language/' . $locale . '/Ucp.php';
    $activity = require __DIR__ . '/../app/Language/' . $locale . '/AccountActivity.php';
    if (!is_string($auth['totpRecoveryInstructions'] ?? null)) {
        throw new RuntimeException('Auth recovery-code translation is missing: ' . $locale);
    }
    foreach ([
        'recoveryCodesHeading',
        'recoveryCodesOneTimeWarning',
        'regenerateRecoveryCodes',
        'copyRecoveryCodes',
        'backToSecurity',
    ] as $key) {
        if (!is_string($ucp[$key] ?? null) || $ucp[$key] === '') {
            throw new RuntimeException('UCP recovery-code translation is missing: ' . $locale . '.' . $key);
        }
    }
    foreach (['totpRecoveryCodeUsed', 'totpRecoveryCodesRegenerated'] as $key) {
        if (!is_string($activity[$key] ?? null) || $activity[$key] === '') {
            throw new RuntimeException('Recovery-code audit translation is missing: ' . $locale . '.' . $key);
        }
    }
}

$compileDirectory = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-recovery-codes-'
    . bin2hex(random_bytes(8));
if (!mkdir($compileDirectory, 0775, true) && !is_dir($compileDirectory)) {
    throw new RuntimeException('Temporary Smarty compile directory could not be created.');
}
$smarty = new Smarty();
$smarty->setCompileDir($compileDirectory);
$smarty->setTemplateDir(__DIR__ . '/../modules/ucp/Views');
try {
    foreach (['security.tpl', 'recovery_codes.tpl'] as $template) {
        $smarty->createTemplate($template)->compileTemplateSource();
    }
} finally {
    foreach (glob($compileDirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    rmdir($compileDirectory);
}

echo 'TOTP recovery-code contract passed.' . PHP_EOL;
