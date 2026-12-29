<?php

declare(strict_types=1);

namespace Modules\Ucp\Services;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Authentication\AccountSessionGuard;
use FusionGen\Authentication\RecoveryAccountRepository;
use FusionGen\Email\EmailMessage;
use FusionGen\Email\EmailTemplateRepository;
use FusionGen\Email\QueuedMailDispatcher;
use FusionGen\Identity\Principal;
use Modules\Ucp\Infrastructure\SecurityEmailPreferences;
use Modules\Ucp\Infrastructure\SecurityNotificationEvent;
use Modules\Ucp\Infrastructure\SecurityNotificationThrottle;
use Throwable;

final class SecurityNotificationService
{
    private const TEMPLATE = 'security_notification.tpl';

    private ?int $templateId = null;

    public function __construct(
        private readonly QueuedMailDispatcher $mail,
        private readonly EmailTemplateRepository $templates,
        private readonly RecoveryAccountRepository $accounts,
        private readonly AccountSessionGuard $sessions,
        private readonly SecurityNotificationThrottle $throttle,
        private readonly BaseConnection $database,
        private readonly int $suspiciousAttemptCooldown,
        private readonly bool $enabled,
        private readonly string $securityUrl,
        private readonly SecurityEmailPreferences $preferences,
    ) {
    }

    public function newDevice(
        Principal $principal,
        string $ipAddress,
        string $userAgent,
    ): void {
        $this->queue(
            $principal,
            SecurityNotificationEvent::NewDevice,
            $ipAddress,
            $userAgent,
        );
    }

    public function sessionRevoked(
        Principal $principal,
        string $ipAddress,
        string $userAgent,
    ): void {
        $this->queue(
            $principal,
            SecurityNotificationEvent::SessionRevoked,
            $ipAddress,
            $userAgent,
        );
    }

    public function otherSessionsRevoked(
        Principal $principal,
        string $ipAddress,
        string $userAgent,
    ): void {
        $this->queue(
            $principal,
            SecurityNotificationEvent::OtherSessionsRevoked,
            $ipAddress,
            $userAgent,
        );
    }

    public function notify(
        Principal $principal,
        SecurityNotificationEvent $event,
        string $ipAddress,
        string $userAgent,
    ): void {
        $this->queue($principal, $event, $ipAddress, $userAgent);
    }

    public function notifyUsername(
        string $username,
        SecurityNotificationEvent $event,
        string $ipAddress,
        string $userAgent,
    ): void {
        if (!$this->enabled) {
            return;
        }

        $account = $this->accounts->findByUsername(trim($username));
        if ($account === null) {
            return;
        }
        $this->enqueue(
            $account->id,
            $account->email,
            $account->username,
            $this->accountLocale($account->id),
            $event,
            $ipAddress,
            $userAgent,
        );
    }

    private function queue(
        Principal $principal,
        SecurityNotificationEvent $event,
        string $ipAddress,
        string $userAgent,
    ): void {
        if (!$this->enabled) {
            return;
        }

        $account = $this->accounts->findByUsername($principal->username);
        if ($account === null || $account->id !== $principal->accountId) {
            return;
        }
        $locale = in_array($principal->locale, ['en', 'fr', 'es', 'ro', 'de'], true)
            ? $principal->locale
            : 'en';
        $this->enqueue(
            $principal->accountId,
            $account->email,
            $principal->username,
            $locale,
            $event,
            $ipAddress,
            $userAgent,
        );
    }

    private function enqueue(
        int $accountId,
        string $recipient,
        string $username,
        string $locale,
        SecurityNotificationEvent $event,
        string $ipAddress,
        string $userAgent,
    ): void {
        $realmId = $this->sessions->realmId();
        if (!$this->preferences->operatorAllows($event)) {
            return;
        }
        try {
            if (!$this->preferences->accountAllows($realmId, $accountId, $event)) {
                return;
            }
        } catch (Throwable) {
            // A missing migration or unavailable preference store must not suppress critical alerts.
            log_message('warning', 'Security email preferences unavailable; using the site policy.');
        }
        if (
            $event->isSuspiciousAttempt()
            && !$this->throttle->claim(
                $realmId,
                $accountId,
                $event,
                $this->suspiciousAttemptCooldown,
            )
        ) {
            return;
        }
        $templateId = $this->templateId ??= $this->templates->templateId(self::TEMPLATE);
        if ($templateId === null) {
            return;
        }
        $language = $this->language($locale);
        $message = sprintf(
            (string) ($language[$event->messageKey()] ?? ''),
            gmdate('Y-m-d H:i:s'),
            $ipAddress,
            $this->device($userAgent, $language),
        );

        try {
            $this->mail->enqueue(new EmailMessage(
                $recipient,
                (string) ($language[$event->subjectKey()] ?? ''),
                $username,
                $message,
                $templateId,
                $accountId,
                $this->securityUrl,
                (string) ($language['reviewSecurity'] ?? ''),
                $locale,
            ));
        } catch (Throwable $exception) {
            log_message('warning', 'Security notification could not be queued: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function accountLocale(int $accountId): string
    {
        try {
            $row = $this->database->table('account_data')
                ->where('id', $accountId)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            return 'en';
        }

        return match (strtolower((string) ($row['language'] ?? ''))) {
            'french', 'francais', 'fr' => 'fr',
            'spanish', 'espanol', 'es' => 'es',
            'romanian', 'romana', 'ro' => 'ro',
            'german', 'deutsch', 'de' => 'de',
            default => 'en',
        };
    }

    /** @return array<string, string> */
    private function language(string &$locale): array
    {
        if (!in_array($locale, ['en', 'fr', 'es', 'ro', 'de'], true)) {
            $locale = 'en';
        }
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Language'
            . DIRECTORY_SEPARATOR . $locale . DIRECTORY_SEPARATOR
            . 'SecurityNotification.php';
        $language = is_file($path) ? require $path : [];

        return is_array($language) ? $language : [];
    }

    /** @param array<string, string> $language */
    private function device(string $userAgent, array $language): string
    {
        $userAgent = trim($userAgent);

        return $userAgent !== ''
            ? $userAgent
            : (string) ($language['unknownDevice'] ?? '');
    }
}
