<?php

declare(strict_types=1);

namespace FusionGen\Email;

use FusionGen\Authentication\PasswordRecoveryRepository;
use FusionGen\Authentication\RecoveryAccountRepository;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** Delivers a small, bounded batch of leased mail jobs. */
final class MailQueueProcessor
{
    private const PASSWORD_RECOVERY_TEMPLATE = 'password_recovery.tpl';

    public function __construct(
        private readonly MailQueueRepository $queue,
        private readonly MailQueuePayloadCipher $cipher,
        private readonly FusionMailDispatcher $mail,
        private readonly EmailTemplateRepository $templates,
        private readonly RecoveryAccountRepository $accounts,
        private readonly PasswordRecoveryRepository $recoveryTokens,
    ) {
    }

    public function process(int $limit = 5): void
    {
        foreach ($this->queue->claim($limit) as $row) {
            $id = (int) ($row['id'] ?? 0);
            $type = (string) ($row['type'] ?? '');
            $leaseToken = (string) ($row['lease_token'] ?? '');
            $attempts = (int) ($row['attempts'] ?? 0);

            try {
                $payload = $this->cipher->decrypt(
                    $type,
                    (string) ($row['payload'] ?? ''),
                );
            } catch (RuntimeException $exception) {
                $this->queue->failed($id, $leaseToken, $attempts, true);
                log_message('error', 'Invalid mail queue payload was quarantined: {message}', [
                    'message' => $exception->getMessage(),
                ]);
                continue;
            }

            try {
                $delivered = match ($type) {
                    QueuedMailDispatcher::MESSAGE => $this->sendMessage($payload),
                    QueuedMailDispatcher::PASSWORD_RECOVERY => $this->sendPasswordRecovery($payload),
                    default => throw new InvalidArgumentException('Mail queue job type is unsupported.'),
                };
                if ($delivered) {
                    $this->queue->delivered($id, $leaseToken);
                } else {
                    $this->queue->failed($id, $leaseToken, $attempts);
                }
            } catch (InvalidArgumentException $exception) {
                $this->queue->failed($id, $leaseToken, $attempts, true);
                log_message('error', 'Invalid mail queue job was quarantined: {message}', [
                    'message' => $exception->getMessage(),
                ]);
            } catch (Throwable $exception) {
                $this->queue->failed($id, $leaseToken, $attempts);
                log_message('warning', 'Queued email delivery failed: {message}', [
                    'message' => $exception->getMessage(),
                ]);
            }
        }
    }

    /** @param array<string, mixed> $payload */
    private function sendMessage(array $payload): bool
    {
        return $this->mail->send(new EmailMessage(
            (string) ($payload['recipient'] ?? ''),
            (string) ($payload['subject'] ?? ''),
            (string) ($payload['username'] ?? ''),
            (string) ($payload['message'] ?? ''),
            (int) ($payload['templateId'] ?? 0),
            isset($payload['accountId']) ? (int) $payload['accountId'] : null,
            isset($payload['actionUrl']) && is_string($payload['actionUrl'])
                ? $payload['actionUrl']
                : null,
            (string) ($payload['actionLabel'] ?? ''),
            (string) ($payload['locale'] ?? 'en'),
        ));
    }

    /** @param array<string, mixed> $payload */
    private function sendPasswordRecovery(array $payload): bool
    {
        $email = (string) ($payload['email'] ?? '');
        $ipHash = (string) ($payload['ipHash'] ?? '');
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL)
            || preg_match('/^[a-f0-9]{64}$/D', $ipHash) !== 1
        ) {
            throw new InvalidArgumentException('Password recovery queue data is invalid.');
        }

        $account = $this->accounts->findByEmail($email);
        if ($account === null) {
            return true;
        }

        $templateId = $this->templates->templateId(self::PASSWORD_RECOVERY_TEMPLATE);
        if ($templateId === null) {
            throw new RuntimeException('Password recovery email template is unavailable.');
        }

        $token = bin2hex(random_bytes(32));
        if (!$this->recoveryTokens->create($token, $account, $ipHash)) {
            return false;
        }

        try {
            $sent = $this->mail->send(new EmailMessage(
                $account->email,
                (string) ($payload['subject'] ?? ''),
                $account->username,
                (string) ($payload['message'] ?? ''),
                $templateId,
                $account->id,
                (string) ($payload['resetUrl'] ?? '') . rawurlencode($token),
                (string) ($payload['actionLabel'] ?? ''),
                (string) ($payload['locale'] ?? 'en'),
            ));
        } catch (Throwable $exception) {
            $this->recoveryTokens->remove($token);
            throw $exception;
        }
        if (!$sent) {
            $this->recoveryTokens->remove($token);
        }

        return $sent;
    }
}
