<?php

declare(strict_types=1);

namespace FusionGen\Email;

/** Stores mail work durably and wakes the request-driven worker. */
final class QueuedMailDispatcher
{
    public const MESSAGE = 'message';
    public const PASSWORD_RECOVERY = 'password_recovery';

    public function __construct(
        private readonly MailQueueRepository $queue,
        private readonly MailQueueScheduler $scheduler,
        private readonly bool $enabled,
    ) {
    }

    public function enqueue(EmailMessage $message): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $queued = $this->queue->enqueue(self::MESSAGE, [
            'recipient' => $message->recipient,
            'subject' => $message->subject,
            'username' => $message->username,
            'message' => $message->message,
            'templateId' => $message->templateId,
            'accountId' => $message->accountId,
            'actionUrl' => $message->actionUrl,
            'actionLabel' => $message->actionLabel,
            'locale' => $message->locale,
        ]);
        if ($queued) {
            $this->scheduler->schedule();
        }

        return $queued;
    }

    public function enqueuePasswordRecovery(
        string $email,
        string $ipHash,
        string $subject,
        string $message,
        string $actionLabel,
        string $resetUrl,
        string $locale,
    ): bool {
        if (!$this->enabled) {
            return false;
        }

        $email = mb_strtolower(trim($email));
        $siteRoot = rtrim(site_url('/'), '/') . '/';
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL)
            || preg_match('/^[a-f0-9]{64}$/D', $ipHash) !== 1
            || !in_array($locale, ['en', 'fr', 'es', 'ro', 'de'], true)
            || !filter_var($resetUrl, FILTER_VALIDATE_URL)
            || !str_starts_with($resetUrl, $siteRoot)
        ) {
            return false;
        }

        $queued = $this->queue->enqueue(self::PASSWORD_RECOVERY, [
            'email' => $email,
            'ipHash' => $ipHash,
            'subject' => $subject,
            'message' => $message,
            'actionLabel' => $actionLabel,
            'resetUrl' => $resetUrl,
            'locale' => $locale,
        ]);
        if ($queued) {
            $this->scheduler->schedule();
        }

        return $queued;
    }
}
