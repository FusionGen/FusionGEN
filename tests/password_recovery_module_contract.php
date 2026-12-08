<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$controller = (string) file_get_contents($root . '/modules/auth/Controllers/PasswordRecoveryController.php');
$service = (string) file_get_contents($root . '/modules/auth/Infrastructure/PasswordRecoveryService.php');
$service .= (string) file_get_contents($root . '/app/FusionGen/Email/MailQueueProcessor.php');
$repository = (string) file_get_contents($root . '/app/FusionGen/Authentication/PasswordRecoveryRepository.php');
$limiter = (string) file_get_contents($root . '/app/FusionGen/Authentication/PasswordRecoveryRateLimiter.php');
$manifest = json_decode(
    (string) file_get_contents($root . '/modules/auth/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

foreach ([
    'validateData(',
    'valid_email',
    'regex_match[/^[a-f0-9]{64}$/]',
    'min_length[12]|max_length[',
    'passwordPolicy->maximumLength()',
    'matches[new_password]',
    'isAJAX()',
    "module_service('auth', 'passwordRecovery')",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Native recovery controller is missing required CI4 protection: ' . $expected);
    }
}
foreach (['bin2hex(random_bytes(32))', 'new EmailMessage(', 'PasswordResetter', 'hash_equals'] as $expected) {
    if (!str_contains($service, $expected)) {
        throw new RuntimeException('Recovery service is missing secure delivery or reset handling: ' . $expected);
    }
}
foreach ([
    '?RecoveryAccount',
    '$account === null',
    "'fusiongen.account.passwordChanged'",
    'AccountActivityEvent::PasswordChanged',
] as $expected) {
    if (!str_contains($service . $controller, $expected)) {
        throw new RuntimeException('Password-reset security notification is incomplete: ' . $expected);
    }
}
foreach ([
    "hash('sha256', \$token)",
    'affectedRows()',
    'time >=',
    'SELECT *',
    'FOR UPDATE',
    'transBegin()',
    'transCommit()',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Recovery tokens must be hashed, expiring and single use.');
    }
}
foreach (['FILTER_VALIDATE_IP', 'ON DUPLICATE KEY UPDATE', 'maximumStoredAttempts', 'transBegin()', 'transRollback()'] as $expected) {
    if (!str_contains($limiter, $expected)) {
        throw new RuntimeException('Recovery rate limiting must fail closed and update atomically: ' . $expected);
    }
}
if (!str_contains($controller, "'csrfHash' => csrf_hash()")) {
    throw new RuntimeException('Recovery AJAX errors must rotate the CSRF token.');
}
if (($manifest['permissions']['view']['default'] ?? null) !== true) {
    throw new RuntimeException('Password recovery must remain available to guests by its manifest permission.');
}
foreach ([
    '/application/helpers/email_helper.php',
    '/application/modules/auth/controllers/Password_recovery.php',
    '/application/modules/auth/models/Password_recovery_model.php',
    '/application/modules/auth/js/recovery.js',
    '/application/views/email_templates/password_recovery.tpl',
] as $legacy) {
    if (file_exists($root . $legacy)) {
        throw new RuntimeException('Legacy password recovery artefact still exists: ' . $legacy);
    }
}

echo "Password recovery module contract passed.\n";
