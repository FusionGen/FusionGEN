<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Email\EmailMessage;
use FusionGen\Email\EmailTemplateRenderer;
use FusionGen\Rendering\SmartyRenderer;

if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return $key;
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';
require __DIR__ . '/../app/FusionGen/Email/EmailMessage.php';
require __DIR__ . '/../app/FusionGen/Email/EmailTemplateRenderer.php';

$dispatcher = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Email/FusionMailDispatcher.php');
$repository = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Email/EmailTemplateRepository.php');
$logs = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Email/EmailLogRepository.php');
$service = (string) file_get_contents(__DIR__ . '/../app/Config/Services.php');
$mail = (string) file_get_contents(__DIR__ . '/../app/Config/MailSettings.php');

foreach ([
    'mail.php',
    'email_templates',
    'email_log',
    'setMessage($this->renderer->render',
    'SMTPPass',
    'useOwnSmtpSettings',
] as $expected) {
    $source = match ($expected) {
        'email_templates' => $repository,
        'email_log' => $logs,
        'mail.php' => $mail,
        default => $dispatcher,
    };
    if (!str_contains($source, $expected)) {
        throw new RuntimeException('Native mail dispatcher contract is incomplete: ' . $expected);
    }
}
if (!str_contains($repository, 'preg_match(\'/^[a-z][a-z0-9_-]*\\.tpl$/\', $template)')) {
    throw new RuntimeException('Email templates must not accept arbitrary paths.');
}

try {
    new EmailMessage(
        'player@example.test',
        "Unsafe\r\nBcc: attacker@example.test",
        'Player',
        'Message',
        1,
    );
    throw new RuntimeException('Email subjects must reject header injection.');
} catch (InvalidArgumentException) {
    // Expected.
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-email-' . bin2hex(random_bytes(8));
try {
    $message = new EmailMessage(
        'player@example.test',
        'Password reset',
        'Player <script>alert(1)</script>',
        'Use the link below.',
        1,
        7,
        'https://example.test/reset',
        'Reset password',
    );
    $output = (new EmailTemplateRenderer(new SmartyRenderer($compile), __DIR__ . '/../app/Views/email_templates'))->render('password_recovery.tpl', $message, 'FusionGEN');
    if (
        !str_contains($output, '&lt;script&gt;alert(1)&lt;/script&gt;')
        || !str_contains($output, 'https://example.test/reset')
        || !str_contains($output, '<html lang="en">')
    ) {
        throw new RuntimeException('Email Smarty template must escape message data and render a validated action URL.');
    }

    echo 'Fusion mail dispatcher contract passed.' . PHP_EOL;
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}
