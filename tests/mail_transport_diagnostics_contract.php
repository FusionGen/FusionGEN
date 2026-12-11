<?php
declare(strict_types=1);

namespace CodeIgniter\Email {
    class Email
    {
        public bool $sent = false;
        public ?\Throwable $failure = null;
        public bool $debugFailure = false;
        public array $debugIncludes = [];
        public function initialize(array $config): void {}
        public function setFrom(...$args): void {}
        public function setTo(...$args): void {}
        public function setSubject(...$args): void {}
        public function setMessage(...$args): void {}
        public function send($clear): bool { if ($this->failure) throw $this->failure; return $this->sent; }
        public function printDebugger($include): string {
            if ($this->debugFailure) throw new \RuntimeException('private-secret');
            $this->debugIncludes[] = $include;
            return '<pre>hello: 250 OK</pre><br>535 Authentication failed for private-user: private-secret';
        }
    }
}
namespace Config {
    class Site { public bool $hasSmtp = true; public string $serverName = 'Example'; public string $title = 'Example'; }
    class MailSettings {
        public bool $debug = false; public string $sender = 'sender@example.test';
        public bool $useOwnSmtpSettings = false;
    }
}
namespace FusionGen\Email {
    class EmailTemplateRepository { public function templateName($id): string { return 'example.tpl'; } }
    class EmailTemplateRenderer { public function render(...$args): string { return 'Private reset link'; } }
    class EmailLogRepository { public int $count = 0; public function record($message): void { $this->count++; } }
}
namespace {
    use FusionGen\Email\MailTransportDiagnostics;
    require __DIR__ . '/../app/FusionGen/Email/MailTransportDiagnostics.php';
    require __DIR__ . '/../app/FusionGen/Email/FusionMailDispatcher.php';
    require __DIR__ . '/../app/FusionGen/Email/EmailMessage.php';
    function log_message(string $level, string $message, array $context = []): void { $GLOBALS['mailDiagnosticLogs'][] = [$message, $context]; }
    $cases = [
        ['<pre>hello: 250 OK</pre>535 Authentication failed: private-secret', 'authentication'],
        ['<pre>from: 250 OK</pre><pre>to: 550 player@example.test does not exist</pre>', 'recipient_rejected'],
        ['<pre>from: 553 rejected</pre>', 'sender_rejected'],
        ['<pre>starttls: 454 TLS unavailable</pre>', 'encryption'],
        ['Socket connection timed out to private-host', 'connection'],
        ['421 Service unavailable', 'temporary_failure'],
        ['Unknown failure with private-secret', 'transport'],
    ];
    foreach ($cases as [$raw, $category]) {
        $summary = MailTransportDiagnostics::summarize($raw . "\nprivate-user\n" . base64_encode('private-secret') . '\nhttps://example.test/reset?token=private-token');
        if (!str_contains($summary, 'category=' . $category . ';') || preg_match('/private|example|https|<|>|\r|\n/', $summary)) {
            throw new RuntimeException('Diagnostic classification failed or exposed private data: ' . $category);
        }
    }
    $mail = new Config\MailSettings(); $email = new CodeIgniter\Email\Email();
    $logs = new FusionGen\Email\EmailLogRepository();
    $dispatcher = new FusionGen\Email\FusionMailDispatcher($email, new FusionGen\Email\EmailTemplateRepository(), new FusionGen\Email\EmailTemplateRenderer(), $logs, new Config\Site(), $mail);
    $message = new FusionGen\Email\EmailMessage('recipient@example.test', 'Private subject', 'Player', 'Private message', 1);
    $GLOBALS['mailDiagnosticLogs'] = [];
    if ($dispatcher->send($message) || $email->debugIncludes !== [] || count($GLOBALS['mailDiagnosticLogs']) !== 1) throw new RuntimeException('Diagnostics must be off by default.');
    $mail->debug = true; $GLOBALS['mailDiagnosticLogs'] = [];
    if ($dispatcher->send($message) || $email->debugIncludes !== [[]] || count($GLOBALS['mailDiagnosticLogs']) !== 2) throw new RuntimeException('Enabled diagnostics must exclude headers, subject and body.');
    $email->failure = new RuntimeException('Socket private-user:private-secret recipient@example.test');
    if ($dispatcher->send($message)) throw new RuntimeException('Failed delivery returned success.');
    if (preg_match('/private-|recipient@example/', json_encode($GLOBALS['mailDiagnosticLogs']))) throw new RuntimeException('Exceptions or SMTP diagnostics leaked private values.');
    $email->debugFailure = true;
    if ($dispatcher->send($message)) throw new RuntimeException('Diagnostic failure escaped handling.');
    $email->debugFailure = false; $email->failure = null; $email->sent = true;
    if (!$dispatcher->send($message) || $logs->count !== 1) throw new RuntimeException('Successful delivery audit regressed.');
    echo "Mail transport diagnostics passed: opt-in, failure categories/codes, no message/credentials, exception safety and delivery audit.\n";
}
