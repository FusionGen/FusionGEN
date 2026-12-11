<?php

namespace FusionGen\Email;

use CodeIgniter\Email\Email;
use Config\MailSettings;
use Config\Site;
use Throwable;

/** Native FusionGEN mail delivery using CMS templates and the private mail.php config. */
final class FusionMailDispatcher
{
    public function __construct(
        private readonly Email $email,
        private readonly EmailTemplateRepository $templates,
        private readonly EmailTemplateRenderer $renderer,
        private readonly EmailLogRepository $logs,
        private readonly Site $site,
        private readonly MailSettings $mail,
    ) {
    }

    public function send(EmailMessage $message): bool
    {
        return $this->deliver($message);
    }

    /** A fixed local template keeps ACP diagnostics independent of template DB IDs. */
    public function sendTest(EmailMessage $message): bool
    {
        return $this->deliver($message, 'smtp_test.tpl');
    }

    private function deliver(EmailMessage $message, ?string $template = null): bool
    {
        if (!$this->site->hasSmtp || $this->mail->sender === '') {
            return false;
        }

        try {
            $template ??= $this->templates->templateName($message->templateId);
            $serverName = $this->site->serverName !== '' ? $this->site->serverName : $this->site->title;
            $this->email->initialize($this->transport());
            $this->email->setFrom($this->mail->sender, $serverName);
            $this->email->setTo($message->recipient);
            $this->email->setSubject($message->subject);
            $this->email->setMessage($this->renderer->render($template, $message, $serverName));
            if (!$this->email->send(false)) {
                log_message('error', 'FusionGEN email delivery failed for template {template}.', ['template' => $template]);
                $this->diagnose();

                return false;
            }

            $this->logs->record($message);

            return true;
        } catch (Throwable $exception) {
            log_message('error', 'FusionGEN email delivery failed.');
            $this->diagnose($exception);

            return false;
        }
    }

    private function diagnose(?Throwable $exception = null): void
    {
        if (!$this->mail->debug) {
            return;
        }
        try {
            $summary = MailTransportDiagnostics::summarize(
                $this->email->printDebugger([]) . "\n" . ($exception?->getMessage() ?? ''),
            );
            log_message('error', 'FusionGEN mail diagnostics: {summary}', ['summary' => $summary]);
        } catch (Throwable) {
            // Diagnostics must never turn a handled delivery failure into a 500.
            log_message('error', 'FusionGEN mail diagnostics unavailable.');
        }
    }

    /** @return array<string, bool|int|string> */
    private function transport(): array
    {
        if (!$this->mail->useOwnSmtpSettings) {
            return [
                'protocol' => 'mail',
                'mailType' => 'html',
                'charset' => 'UTF-8',
                'wordWrap' => true,
                'validate' => true,
                'CRLF' => "\r\n",
                'newline' => "\r\n",
            ];
        }

        return [
            'protocol' => $this->mail->protocol,
            'SMTPHost' => $this->mail->host,
            'SMTPUser' => $this->mail->username,
            'SMTPPass' => $this->mail->password,
            'SMTPPort' => $this->mail->port,
            'SMTPTimeout' => 5,
            'SMTPKeepAlive' => false,
            'SMTPCrypto' => $this->mail->crypto,
            'mailType' => 'html',
            'charset' => 'UTF-8',
            'wordWrap' => true,
            'validate' => true,
            'CRLF' => "\r\n",
            'newline' => "\r\n",
        ];
    }
}
