<?php

declare(strict_types=1);

namespace FusionGen\Audit;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/** Reads only allowlisted, realm-scoped events from the shared CMS audit log. */
final class AccountActivityRepository
{
    private const MAXIMUM_LIMIT = 20;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly int $realmId,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function recent(int $accountId, int $limit = 5): array
    {
        if ($accountId <= 0 || $this->realmId <= 0) {
            return [];
        }

        $events = array_map(
            static fn (AccountActivityEvent $event): string => $event->value,
            AccountActivityEvent::cases(),
        );

        try {
            $query = $this->database
                ->table('logs')
                ->select('*')
                ->where('module', 'account')
                ->where('type', $this->realmType())
                ->where('user_id', $accountId)
                ->where('status', CmsAuditLogger::STATUS_SUCCEED)
                ->whereIn('event', $events)
                ->orderBy('time', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(max(1, min(self::MAXIMUM_LIMIT, $limit)))
                ->get();

            return $query->getResultArray();
        } catch (Throwable $exception) {
            log_message('warning', 'Account activity could not be loaded: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    private function realmType(): string
    {
        return 'realm:' . $this->realmId;
    }
}
