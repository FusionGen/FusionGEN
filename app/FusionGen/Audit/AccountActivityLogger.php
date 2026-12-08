<?php

declare(strict_types=1);

namespace FusionGen\Audit;

use Throwable;

/** Records realm-scoped account activity without storing request payloads. */
final class AccountActivityLogger
{
    public function __construct(
        private readonly CmsAuditLogger $audit,
        private readonly int $realmId,
    ) {
    }

    public function record(
        int $accountId,
        AccountActivityEvent $event,
        string $ipAddress,
    ): void {
        if ($accountId <= 0 || $this->realmId <= 0) {
            return;
        }

        try {
            $this->audit->record(
                'account',
                $this->realmType(),
                $event->value,
                (string) lang($event->languageKey()),
                [],
                CmsAuditLogger::STATUS_SUCCEED,
                $accountId,
                $ipAddress,
            );
        } catch (Throwable $exception) {
            log_message('warning', 'Account activity could not be recorded: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function realmType(): string
    {
        return 'realm:' . $this->realmId;
    }
}
